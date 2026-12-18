<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\Subscription;
use SynApps\Modules\Commerce\Models\Voucher;
use VmEngine\SynAuth\Models\User;

class OrderCheckout
{
    public function __construct(
        private CheckoutCatalog $catalog,
        private PaymentHubSettings $hub,
        private VoucherPricing $pricing,
    ) {}

    public function sandboxEnabled(): bool
    {
        $simulation = app()->environment('local', 'testing')
            || (app()->environment('staging') && config('finance_payment_hub.staging_simulation') === true);

        return $simulation && config('finance_payment_hub.enabled') !== true;
    }

    public function paidCheckoutEnabled(): bool
    {
        return $this->hub->sells() || $this->sandboxEnabled();
    }

    public function preview(User $learner, string $type, string $slug, ?string $voucherCode): array
    {
        [$product, $voucher, $existing, $draft] = $this->price($learner, $type, $slug, $voucherCode, false);
        if ($existing === null) {
            $this->pricing->ensureCapacity($voucher, $draft);
        }

        return [$product, $existing];
    }

    public function place(User $learner, string $type, string $slug, ?string $voucherCode = null, ?int $expectedAmount = null): Order
    {
        return DB::transaction(function () use ($learner, $type, $slug, $voucherCode, $expectedAmount): Order {
            $learner = User::whereKey($learner->id)->lockForUpdate()->firstOrFail();
            abort_unless($learner->isActive() && $learner->canAccessFrontend(), 403);
            [$product, $voucher, $existing, $draft] = $this->price($learner, $type, $slug, $voucherCode, true);
            if ($expectedAmount !== null && $product['amount_minor'] !== $expectedAmount
                && ! ($type === 'ebook' && $existing?->access_starts_at !== null)) {
                throw ValidationException::withMessages(['price' => 'The total has changed. Review the current price before placing your order.']);
            }
            if ($existing !== null) {
                return $existing;
            }

            $this->pricing->ensureCapacity($voucher, $draft, true);
            if ($product['amount_minor'] === 0 && $voucher === null && $type === 'course') {
                $this->catalog->admitFreeCourse($learner, $product['target_id'], $slug);
            }

            $draft?->update(['status' => 'cancelled']);
            $order = Order::create([
                'public_id' => Str::uuid()->toString(), 'user_id' => $learner->id, 'product_type' => $type,
                'product_key' => $slug, 'status' => 'pending', 'currency' => $product['currency'],
                'amount_minor' => $product['amount_minor'], 'product_snapshot' => $product,
                'voucher_id' => $voucher?->id, 'payment_provider' => $this->provider($product),
                'academy_resource_id' => $type === 'ebook' ? $product['target_id'] : null,
            ]);

            if ($order->amount_minor === 0) {
                $this->fulfill($order, $learner);
                $this->event($order, $learner, 'confirmed', 'free', 'free:'.$order->public_id);
            }

            return $order;
        }, 3);
    }

    /** @return array{array, ?Voucher, ?Order, ?Order} */
    private function price(User $learner, string $type, string $slug, ?string $code, bool $lock): array
    {
        $base = $this->catalog->quote($learner, $type, $slug, $lock);
        if ($type === 'ebook') {
            $owned = Order::activeEbookAccess($learner->id, $base['target_id'])->latest('id')->first();
            if ($owned !== null) {
                return [$owned->product_snapshot, null, $owned, null];
            }
        }
        abort_unless($base['amount_minor'] === 0 || $this->paidCheckoutEnabled(), 404);
        $orders = Order::where('user_id', $learner->id)->where('product_type', $type)->where('product_key', $slug);
        $pending = (clone $orders)->whereIn('status', ['pending', 'payment_review'])
            ->when($lock, fn ($query) => $query->lockForUpdate());
        $issued = (clone $pending)->whereNotNull('hub_request')->latest('id')->first();
        if ($issued !== null) {
            return [$issued->product_snapshot, null, $issued, null];
        }

        $draft = $pending->where('status', 'pending')->latest('id')->first();
        if ($code !== null && $draft && ($draft->product_snapshot['voucher_code'] ?? null) === strtoupper($code)
            && $draft->payment_provider === $this->provider($draft->product_snapshot)) {
            return [$draft->product_snapshot, null, $draft, null];
        }

        [$product, $voucher] = $this->pricing->quote($base, $type, $code, $lock);
        $provider = $this->provider($product);
        abort_if($provider !== null && ($product['currency'] !== 'IDR' || $product['amount_minor'] % 100 !== 0), 409);
        if ($draft && $draft->payment_provider === $provider && $draft->product_snapshot == $product) {
            return [$product, $voucher, $draft, null];
        }

        if ($product['amount_minor'] === 0) {
            $active = (clone $orders)->where('voucher_id', $voucher?->id)->where('status', 'activated')
                ->where(fn ($query) => $query->whereNull('access_ends_at')->orWhere('access_ends_at', '>', now()))
                ->latest('id')->first();
            if ($active && $active->product_snapshot == $product) {
                return [$product, $voucher, $active, null];
            }
        }

        return [$product, $voucher, null, $draft];
    }

    private function provider(array $product): ?string
    {
        return $product['amount_minor'] > 0 && $this->hub->sells() ? PaymentHubCheckout::PROVIDER : null;
    }

    public function cancelDraft(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            [$order] = $this->lock($order);
            if ($order->status === 'cancelled' && $order->hub_request === null) {
                return;
            }
            abort_unless($order->status === 'pending' && $order->hub_request === null, 409, 'Only a draft without payment instructions can be cancelled.');
            $order->update(['status' => 'cancelled']);
        }, 3);
    }

    /**
     * The caller must verify a provider event before calling this method.
     * Redirects and learner input are never proof of payment.
     */
    public function confirm(Order $order, string $provider, string $reference, int $amount, string $currency, ?User $operator = null): void
    {
        DB::transaction(function () use ($order, $provider, $reference, $amount, $currency, $operator): void {
            [$order, $learner] = $this->lock($order);
            abort_unless($order->amount_minor === $amount && $order->currency === $currency && $amount > 0, 409, 'Payment does not match this order.');

            if ($order->events()->where('type', 'confirmed')->where('provider', $provider)->where('reference', $reference)->exists()) {
                return;
            }

            $recoverable = $provider === PaymentHubCheckout::PROVIDER && $order->payment_provider === $provider
                && in_array($order->status, ['failed', 'expired', 'cancelled', 'payment_review'], true);
            abort_unless($order->status === 'pending' || $recoverable, 409, 'This order cannot be confirmed.');
            abort_unless($learner->isActive() && $learner->canAccessFrontend(), 409, 'The learner account is unavailable.');
            $this->event($order, $operator, 'confirmed', $provider, $reference);
            $this->fulfill($order, $learner);
        }, 3);
    }

    public function refund(Order $order, string $provider, string $reference, User $operator, string $reason): void
    {
        DB::transaction(function () use ($order, $provider, $reference, $operator, $reason): void {
            [$order] = $this->lock($order);
            if ($order->events()->where('type', 'refunded')->where('provider', $provider)->where('reference', $reference)->exists()) {
                return;
            }

            abort_unless($order->status === 'paid' && $order->amount_minor > 0, 409, 'Only paid orders can be refunded.');
            $this->event($order, $operator, 'refunded', $provider, $reference, $reason);
            CourseEntitlement::where('user_id', $order->user_id)->where('source_key', $order->grantSource())
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);
            if ($order->subscription_id !== null) {
                Subscription::where('user_id', $order->user_id)->whereKey($order->subscription_id)->update(['status' => 'cancelled']);
            }
            $order->update(['status' => 'refunded']);
        }, 3);
    }

    /** @return array{Order, User} */
    private function lock(Order $order): array
    {
        $learner = User::whereKey($order->user_id)->lockForUpdate()->firstOrFail();

        return [Order::whereKey($order->id)->lockForUpdate()->firstOrFail(), $learner];
    }

    private function fulfill(Order $order, User $learner): void
    {
        $product = $order->product_snapshot;
        abort_unless(Course::query()->inCatalog()->whereKey($product['courses'])->count() === count($product['courses']), 409, 'An included course is unavailable.');

        $startsAt = now();
        $endsAt = $product['access_days'] === null ? null : $startsAt->copy()->addDays($product['access_days']);
        $subscription = null;
        $grantType = $order->amount_minor === 0 ? 'free' : 'purchase';

        if ($order->product_type === 'path') {
            $path = LearningPath::query()->inCatalog()->whereKey($product['target_id'])->lockForUpdate()->firstOrFail();
            $enrollment = $path->enrollments()->firstOrCreate(['user_id' => $learner->id], ['learning_path_version_id' => $product['path_version_id']]);
            abort_unless($enrollment->learning_path_version_id === $product['path_version_id'], 409, 'The path version changed. Refresh checkout.');
            $grantType = 'learning_path';
        } elseif ($order->product_type === 'ebook') {
            $resource = AcademyResource::query()->inLibrary()->where('kind', 'ebook')->lockForUpdate()->findOrFail($order->academy_resource_id);
            abort_unless($resource->availablePdfPath() !== null, 409, 'The e-book file is unavailable.');
            abort_if(Order::activeEbookAccess($learner->id, $resource->id)->whereKeyNot($order->id)->exists(), 409, 'The learner already has access to this e-book.');
        } elseif ($order->product_type === 'subscription') {
            $end = Subscription::where('user_id', $learner->id)->where('subscription_plan_id', $product['target_id'])
                ->where('status', 'active')->where('period_end', '>', $startsAt)->max('period_end');
            if ($end !== null) {
                $startsAt = Carbon::parse($end);
                $endsAt = $startsAt->copy()->addDays($product['access_days']);
            }
            $subscription = Subscription::create([
                'user_id' => $learner->id, 'subscription_plan_id' => $product['target_id'], 'status' => 'active',
                'starts_at' => $startsAt, 'period_end' => $endsAt, 'plan_snapshot' => $product,
            ]);
            $grantType = 'subscription';
        }

        foreach ($product['courses'] as $courseId) {
            CourseEntitlement::create([
                'user_id' => $learner->id, 'course_id' => $courseId, 'source_kind' => $grantType,
                'source_key' => $order->grantSource(), 'subscription_id' => $subscription?->id,
                'starts_at' => $startsAt, 'expires_at' => $endsAt,
            ]);
        }

        $order->update([
            'status' => $order->amount_minor === 0 ? 'activated' : 'paid', 'subscription_id' => $subscription?->id,
            'paid_at' => $order->amount_minor > 0 ? ($order->paid_at ?? now()) : null, 'access_starts_at' => $startsAt, 'access_ends_at' => $endsAt,
        ]);
    }

    private function event(Order $order, ?User $actor, string $type, string $provider, string $reference, ?string $reason = null): void
    {
        try {
            $order->events()->create([
                'actor_id' => $actor?->id, 'type' => $type, 'provider' => $provider, 'reference' => $reference,
                'amount_minor' => $order->amount_minor, 'currency' => $order->currency, 'note' => $reason,
            ]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'The payment reference has already been recorded.');
        }
    }
}
