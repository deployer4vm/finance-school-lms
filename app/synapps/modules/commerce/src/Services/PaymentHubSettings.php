<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Services;

class PaymentHubSettings
{
    public function ready(): bool
    {
        $url = parse_url((string) config('finance_payment_hub.url'));
        $token = (string) config('finance_payment_hub.token');
        $secret = (string) config('finance_payment_hub.webhook_secret');

        return isset($url['host']) && ($url['scheme'] ?? null) === 'https'
            && in_array($url['path'] ?? '', ['', '/'], true)
            && ! isset($url['user']) && ! isset($url['pass']) && ! isset($url['query']) && ! isset($url['fragment'])
            && $token !== '' && strlen($secret) >= 24 && ! hash_equals($token, $secret);
    }

    public function sells(): bool
    {
        return config('finance_payment_hub.enabled') === true && $this->ready()
            && preg_match('/^[A-Za-z0-9._:-]{1,32}$/D', (string) config('finance_payment_hub.va_channel')) === 1;
    }
}
