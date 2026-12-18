<?php

return [
    'enabled' => env('ACADEMY_PAYMENT_HUB_ENABLED', false),
    'staging_simulation' => env('ACADEMY_COMMERCE_STAGING_SIMULATION', false),
    'url' => env('ACADEMY_PAYMENT_HUB_URL'),
    'token' => env('ACADEMY_PAYMENT_HUB_TOKEN'),
    'webhook_secret' => env('ACADEMY_PAYMENT_HUB_WEBHOOK_SECRET'),
    'va_channel' => env('ACADEMY_PAYMENT_HUB_VA_CHANNEL'),
];
