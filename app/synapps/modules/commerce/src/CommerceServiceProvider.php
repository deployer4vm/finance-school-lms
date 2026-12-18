<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce;

use Illuminate\Support\ServiceProvider;
use VmEngine\Synapse\Traits\AutoRegistersComponents;

class CommerceServiceProvider extends ServiceProvider
{
    use AutoRegistersComponents;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/payment-hub.php', 'finance_payment_hub');
        $this->registerComponents();
    }

    public function boot(): void
    {
        //
    }
}
