<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Services\PaymentHubCheckout;
use SynApps\Modules\Commerce\Services\PaymentHubSettings;
use Throwable;

#[Signature('academy:payments:reconcile {--limit=20 : Maximum number of orders to check}')]
#[Description('Read confirmed Payment Hub statuses and retry local fulfillment')]
class ReconcileAcademyPayments extends Command
{
    public function handle(PaymentHubSettings $settings, PaymentHubCheckout $checkout): int
    {
        if (! $settings->ready()) {
            $this->error('Payment Hub credentials and HTTPS origin are required.');

            return self::FAILURE;
        }

        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        if ($limit === false) {
            $this->error('Select a limit between 1 and 100.');

            return self::FAILURE;
        }

        $orders = Order::where('payment_provider', PaymentHubCheckout::PROVIDER)
            ->whereIn('status', ['pending', 'payment_review'])->whereNotNull('hub_order_id')
            ->where(fn ($query) => $query->whereNull('hub_checked_at')->orWhere('hub_checked_at', '<=', now()->subMinutes(5)))
            ->orderBy('hub_checked_at')->orderBy('id')->limit($limit)->get();
        $failures = 0;

        foreach ($orders as $order) {
            try {
                $checkout->refresh($order);
                if ($order->refresh()->status === 'payment_review') {
                    $failures++;
                    $this->warn('Fulfillment requires review for order '.$order->public_id.'.');
                }
            } catch (Throwable) {
                Order::whereKey($order->id)->update(['hub_checked_at' => now()]);
                $failures++;
                $this->warn('Unable to reconcile order '.$order->public_id.'.');
            }
        }

        $this->info($orders->count().' orders checked.');

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
