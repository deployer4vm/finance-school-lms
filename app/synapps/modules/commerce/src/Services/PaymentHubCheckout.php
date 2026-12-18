<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Services;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use SynApps\Modules\Commerce\Models\Order;
use VmEngine\SynAuth\Models\User;

class PaymentHubCheckout
{
    public const PROVIDER = 'payment_hub';

    public const EVENT_STATUS = [
        'payment.paid' => 'PAID', 'payment.failed' => 'FAILED',
        'payment.expired' => 'EXPIRED', 'payment.cancelled' => 'CANCELLED',
    ];

    public function __construct(private PaymentHubSettings $settings, private OrderCheckout $checkout) {}

    public function loadInstructions(Order $order, User $learner): void
    {
        abort_unless($order->payment_provider === self::PROVIDER && $order->user_id === $learner->id, 404);
        abort_unless($this->settings->ready(), 503);

        $order = DB::transaction(function () use ($order, $learner): Order {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'pending' && $order->hub_request === null) {
                abort_unless($this->settings->sells(), 409, 'New payment instructions are paused.');
                $order->update(['hub_request' => $this->snapshot($order, $learner)]);
            }

            return $order;
        }, 3);

        if ($order->status !== 'pending') {
            return;
        }

        if ($order->hub_order_id !== null) {
            $this->refresh($order);

            return;
        }

        $response = $this->call(fn () => $this->client()->withHeaders(['Idempotency-Key' => 'finance-school:'.$order->public_id])
            ->post('/orders', $order->hub_request));
        $this->applyResponse($order, $response);
    }

    public function refresh(Order $order): void
    {
        abort_unless($this->settings->ready() && $order->payment_provider === self::PROVIDER && $order->hub_order_id !== null, 503);
        $response = $this->call(fn () => $this->client()->get('/orders/'.$order->hub_order_id));
        $this->applyResponse($order, $response);
    }

    public function applyEvent(string $eventId, string $hash, string $eventType, array $payment): void
    {
        abort_unless(isset(self::EVENT_STATUS[$eventType]) && ($payment['status'] ?? null) === self::EVENT_STATUS[$eventType], 422);
        abort_unless(is_string($payment['client_order_id'] ?? null) && Str::isUuid($payment['client_order_id']), 422);
        $order = Order::where('public_id', $payment['client_order_id'])->where('payment_provider', self::PROVIDER)->firstOrFail();

        $this->apply($order, $payment, ['event_id' => $eventId, 'payload_hash' => $hash]);
    }

    private function applyResponse(Order $order, array $data): void
    {
        $data['payment_order_id'] = $data['id'] ?? null;
        $this->apply($order, $data, null);
    }

    /** All fulfillment paths share one capture reference per Hub order. */
    private function apply(Order $order, array $payment, ?array $event): void
    {
        DB::transaction(function () use ($order, $payment, $event): void {
            User::withTrashed()->whereKey($order->user_id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $hubId = $payment['payment_order_id'] ?? null;
            $value = data_get($payment, 'amount.value');
            $status = $payment['status'] ?? null;
            abort_unless(
                $order->payment_provider === self::PROVIDER && $order->hub_request !== null
                && is_string($hubId) && Str::isUlid($hubId)
                && ($order->hub_order_id === null || $order->hub_order_id === $hubId)
                && ($payment['client_order_id'] ?? null) === $order->public_id
                && ($payment['business_reference'] ?? null) === $order->public_id
                && $order->currency === 'IDR' && $order->amount_minor > 0 && $order->amount_minor % 100 === 0
                && data_get($payment, 'amount.currency') === 'IDR' && is_int($value)
                && $value === intdiv($order->amount_minor, 100)
                && in_array($status, ['CREATED', 'PENDING', 'UNKNOWN', 'REVIEW', 'PAID', 'FAILED', 'EXPIRED', 'CANCELLED'], true),
                409, 'Payment Hub response does not match this order.',
            );

            if ($event !== null) {
                $inserted = DB::table('commerce_hub_events')->insertOrIgnore($event + ['order_id' => $order->id, 'created_at' => now()]);
                if ($inserted === 0) {
                    $previous = DB::table('commerce_hub_events')->where('event_id', $event['event_id'])->first();
                    abort_unless($previous && (int) $previous->order_id === $order->id && hash_equals($previous->payload_hash, $event['payload_hash']), 409);

                    return;
                }
            }

            $order->hub_order_id = $hubId;
            $order->hub_checked_at = now();
            if ($status === 'PAID') {
                $order->hub_instructions = null;
                $order->paid_at ??= now();
                $order->save();

                try {
                    $this->checkout->confirm($order, self::PROVIDER, 'capture:'.$hubId, $order->amount_minor, $order->currency);
                } catch (HttpExceptionInterface|ModelNotFoundException $exception) {
                    if ($exception instanceof HttpExceptionInterface && ! in_array($exception->getStatusCode(), [403, 404, 409], true)) {
                        throw $exception;
                    }
                    if ($order->status !== 'refunded') {
                        $order->update(['status' => 'payment_review']);
                    }
                }

                return;
            }
            if ($order->status === 'pending') {
                if (in_array($status, ['FAILED', 'EXPIRED', 'CANCELLED'], true)) {
                    $order->status = Str::lower($status);
                    $order->hub_instructions = null;
                } elseif ($event === null) {
                    $order->hub_instructions = $this->instructions($payment);
                }
            }
            $order->save();
        }, 3);
    }

    private function snapshot(Order $order, User $learner): array
    {
        abort_unless($order->amount_minor > 0 && $order->amount_minor % 100 === 0 && $order->currency === 'IDR', 409);
        $amount = intdiv($order->amount_minor, 100);
        $title = Str::limit((string) $order->product_snapshot['title'], 240, '');

        return [
            'client_order_id' => $order->public_id, 'business_type' => 'finance_school_'.$order->product_type,
            'business_reference' => $order->public_id, 'description' => $title,
            'amount' => ['value' => $amount, 'currency' => 'IDR'],
            'customer' => ['reference' => 'student-'.$learner->id],
            'payment_method' => 'VA', 'payment_channel' => config('finance_payment_hub.va_channel'),
            'items' => [['reference' => Str::limit($order->product_key, 120, ''), 'name' => $title, 'quantity' => 1, 'unit_amount' => $amount]],
        ];
    }

    private function instructions(array $payment): ?array
    {
        $attempt = data_get($payment, 'attempts.0', []);
        $action = data_get($attempt, 'payment_action', []);
        $number = $action['number'] ?? null;
        if (($payment['status'] ?? null) !== 'PENDING' || ($attempt['status'] ?? null) !== 'PENDING'
            || ($action['type'] ?? null) !== 'VIRTUAL_ACCOUNT' || ! is_string($number) || preg_match('/^[0-9]{5,40}$/D', $number) !== 1) {
            return null;
        }

        return [
            'number' => $number,
            'channel' => is_string($payment['payment_channel'] ?? null) ? Str::limit($payment['payment_channel'], 32, '') : null,
            'expires_at' => is_string($attempt['expires_at'] ?? null) ? Str::limit($attempt['expires_at'], 40, '') : null,
        ];
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('finance_payment_hub.url'), '/').'/api/v1/payment-hub')
            ->withToken((string) config('finance_payment_hub.token'))->acceptJson()
            ->withoutRedirecting()->connectTimeout(3)->timeout(10);
    }

    private function call(callable $request): array
    {
        try {
            /** @var Response $response */
            $response = $request();
        } catch (ConnectionException) {
            throw new PaymentHubUnavailable('Payment Hub connection unavailable.');
        }

        $data = $response->json('data');
        if (! in_array($response->status(), [200, 201], true) || ! is_array($data)) {
            throw new PaymentHubUnavailable('Payment Hub returned a response that requires retry or review.');
        }

        return $data;
    }
}
