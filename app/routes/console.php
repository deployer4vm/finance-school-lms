<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use SynApps\Modules\Commerce\Services\PaymentHubSettings;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('academy:payments:reconcile --limit=10')
    ->everyFiveMinutes()->withoutOverlapping(15)
    ->when(fn (): bool => app(PaymentHubSettings::class)->ready())
    ->onFailure(fn () => Log::warning('Payment Hub reconciliation requires operator review.'));

Schedule::command('academy:notifications:remind-live')
    ->everyFifteenMinutes()->withoutOverlapping(30)
    ->onFailure(fn () => Log::warning('Live session reminders could not be generated.'));
