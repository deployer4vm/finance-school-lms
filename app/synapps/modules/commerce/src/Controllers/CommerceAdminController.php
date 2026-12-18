<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;
use SynApps\Modules\Commerce\Services\OrderCheckout;
use SynApps\Modules\Commerce\Services\PaymentHubCheckout;

class CommerceAdminController extends Controller
{
    public function __construct(private CourseEditorialAccess $access, private OrderCheckout $checkout) {}

    public function catalog(Request $request): View
    {
        $actor = $this->access->actor($request, 'commerce.catalog.read');
        $canEdit = $actor->can('commerce.catalog.update');
        $courses = Course::query()->inCatalog()->with('publishedVersion')->orderBy('slug')->get();
        $paths = LearningPath::query()->inCatalog()->with('publishedVersion')->orderBy('slug')->get();
        $offers = Offer::query()->get();
        $plans = SubscriptionPlan::query()->with('courses:id')->orderBy('name')->get();
        $slug = $request->validate(['plan' => ['nullable', 'string', 'max:100']])['plan'] ?? null;
        $editPlan = $plans->firstWhere('slug', $slug);

        return view('commerce::backend.offers', compact('canEdit', 'courses', 'paths', 'offers', 'plans', 'editPlan'));
    }

    public function saveOffer(Request $request): RedirectResponse
    {
        $this->access->actor($request, 'commerce.catalog.update');
        $data = $request->validate([
            'kind' => ['required', Rule::in(['course', 'path'])],
            'target' => ['required', 'integer', 'min:1'],
            'published' => ['required', 'boolean'],
            'price' => ['required', 'integer', 'between:0,1000000000'],
            'access_days' => ['nullable', 'integer', 'between:1,3650'],
            'free_enrollment_limit' => ['nullable', 'integer', 'between:1,1000000'],
            'free_enrollment_closes_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        DB::transaction(function () use ($data): void {
            $course = $data['kind'] === 'course';
            $target = ($course ? Course::query() : LearningPath::query())->inCatalog()->lockForUpdate()->findOrFail($data['target']);
            $freeCourse = $course && (int) $data['price'] === 0;
            Offer::updateOrCreate(
                [$course ? 'course_id' : 'learning_path_id' => $target->id],
                [
                    'is_published' => $data['published'], 'amount_minor' => (int) $data['price'] * 100, 'access_days' => $data['access_days'] ?? null,
                    'free_enrollment_limit' => $freeCourse ? ($data['free_enrollment_limit'] ?? null) : null,
                    'free_enrollment_closes_at' => $freeCourse && isset($data['free_enrollment_closes_at'])
                        ? Carbon::createFromFormat('!Y-m-d\TH:i', $data['free_enrollment_closes_at'], 'Asia/Jakarta')->utc() : null,
                ],
            );
        }, 3);

        return redirect()->route('backend.commerce.offers.index')->with([
            'success' => 'Offer saved.',
            'saved_offer' => $data['kind'].'-'.$data['target'],
        ]);
    }

    public function savePlan(Request $request): RedirectResponse
    {
        $this->access->actor($request, 'commerce.catalog.update');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:100'],
            'edit_slug' => ['nullable', 'same:slug'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'price' => ['required', 'integer', 'between:1,1000000000'],
            'period_days' => ['required', 'integer', 'between:1,3650'],
            'courses' => ['required', 'array', 'min:1', 'max:100'],
            'courses.*' => ['required', 'integer', 'distinct'],
        ]);

        DB::transaction(function () use ($data): void {
            $plan = SubscriptionPlan::where('slug', $data['slug'])->lockForUpdate()->first();
            if ($plan && empty($data['edit_slug'])) {
                throw ValidationException::withMessages(['slug' => 'A plan already uses this slug. Open that plan to edit it.']);
            }
            abort_if(! $plan && ! empty($data['edit_slug']), 404);
            $courseIds = Course::query()->inCatalog()->whereKey($data['courses'])->orderBy('id')->lockForUpdate()->pluck('id');
            if ($courseIds->count() !== count($data['courses'])) {
                throw ValidationException::withMessages(['courses' => 'Select published courses.']);
            }

            $plan ??= new SubscriptionPlan(['slug' => $data['slug']]);
            $plan->fill([
                'name' => $data['name'], 'status' => $data['status'], 'currency' => 'IDR',
                'amount_minor' => (int) $data['price'] * 100, 'period_days' => $data['period_days'],
            ])->save();
            $plan->courses()->sync($courseIds->all());
        }, 3);

        return redirect()->route('backend.commerce.offers.index', ['plan' => $data['slug']])->with('success', 'Plan saved.');
    }

    public function orders(Request $request): View
    {
        $actor = $this->access->actor($request, 'commerce.orders.read');
        $canUpdate = $actor->can('commerce.orders.update') && $this->checkout->sandboxEnabled();
        $status = $request->validate(['status' => ['nullable', Rule::in(['pending', 'paid', 'activated', 'refunded', 'cancelled', 'failed', 'expired', 'payment_review'])]])['status'] ?? null;
        $orders = Order::query()->when($status, fn ($query) => $query->where('status', $status))
            ->with('events')->latest('id')->paginate(20)->withQueryString();

        return view('commerce::backend.orders', compact('canUpdate', 'orders', 'status'));
    }

    public function confirm(Request $request, string $publicId): RedirectResponse
    {
        $operator = $this->access->actor($request, 'commerce.orders.update');
        abort_unless($this->checkout->sandboxEnabled(), 404);
        $order = Order::where('public_id', $publicId)->firstOrFail();
        abort_if($order->payment_provider === PaymentHubCheckout::PROVIDER, 404);
        $this->checkout->confirm($order, 'sandbox', 'confirmed:'.$publicId, $order->amount_minor, $order->currency, $operator);

        return back()->with('success', 'Sandbox payment confirmed.');
    }

    public function refund(Request $request, string $publicId): RedirectResponse
    {
        $operator = $this->access->actor($request, 'commerce.orders.update');
        abort_unless($this->checkout->sandboxEnabled(), 404);
        $order = Order::where('public_id', $publicId)->firstOrFail();
        abort_if($order->payment_provider === PaymentHubCheckout::PROVIDER, 404);
        abort_unless($order->events()->where('provider', 'sandbox')->where('type', 'confirmed')->exists(), 404);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $this->checkout->refund($order, 'sandbox', 'refunded:'.$publicId, $operator, $reason);

        return back()->with('success', 'Sandbox refund recorded.');
    }
}
