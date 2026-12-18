<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use JsonException;
use SynApps\Modules\Commerce\Services\PaymentHubCheckout;
use SynApps\Modules\Commerce\Services\PaymentHubSettings;

class PaymentHubWebhookController
{
    public function __invoke(Request $request, PaymentHubSettings $settings, PaymentHubCheckout $checkout): Response
    {
        abort_unless($settings->ready(), 404);
        $eventId = $request->header('X-Payment-Event-Id', '');
        $timestamp = $request->header('X-Payment-Timestamp', '');
        $signature = $request->header('X-Payment-Signature', '');
        $body = $request->getContent();
        abort_if(strlen($body) > 32768, 413);
        abort_unless(preg_match('/^[A-Za-z0-9._:-]{1,120}$/D', $eventId) === 1
            && preg_match('/^[0-9]{10}$/D', $timestamp) === 1 && abs(now()->timestamp - (int) $timestamp) <= 300
            && preg_match('/^v1=[a-f0-9]{64}$/D', $signature) === 1, 401);
        $expected = 'v1='.hash_hmac('sha256', $eventId.'.'.$timestamp.'.'.$body, (string) config('finance_payment_hub.webhook_secret'));
        abort_unless(hash_equals($expected, $signature), 401);

        try {
            $event = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(422);
        }
        abort_unless(is_array($event) && ($event['event_id'] ?? null) === $eventId
            && is_string($event['event_type'] ?? null) && is_array($event['data'] ?? null), 422);
        $checkout->applyEvent($eventId, hash('sha256', $body), $event['event_type'], $event['data']);

        return response()->noContent();
    }
}
