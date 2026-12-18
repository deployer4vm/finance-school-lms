<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands\Concerns;

use Illuminate\Support\Facades\Schema;
use Throwable;

use function Laravel\Prompts\text;

/**
 * Passkey questions shared by synauth:install and synauth:config.
 *
 * passkeys.rp_id is the domain every passkey is bound to. Browsers only accept APP_URL's host
 * or a parent domain of it, and only use a passkey on that domain and its subdomains, so a
 * wrong value silently breaks passkey sign-in; the prompt refuses one up front.
 */
trait PromptsForPasskeys
{
    /**
     * Ask for passkeys.rp_id. Blank keeps the default: APP_URL's host.
     */
    protected function askPasskeyDomain(string $current): string
    {
        $domain = text(
            label: 'Passkey domain (rp_id)',
            default: $current,
            required: false,
            validate: fn (string $value): ?string => $this->passkeyDomainError($value),
            hint: 'Blank = '.$this->appUrlHost().'. A parent domain (e.g. example.com) shares passkeys across its subdomains.',
        );

        return $this->normalizePasskeyDomain($domain);
    }

    /**
     * Why browsers would refuse this rp_id for APP_URL, or null when it is usable.
     */
    protected function passkeyDomainError(string $domain): ?string
    {
        $domain = $this->normalizePasskeyDomain($domain);
        $host = $this->appUrlHost();

        if ($domain === '' || $domain === $host) {
            return null;
        }

        if (preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)*$/', $domain) !== 1) {
            return 'Enter a bare domain such as example.com: no scheme, port or path.';
        }

        if (! str_ends_with($host, '.'.$domain)) {
            return 'Must be '.$host.' (the APP_URL host) or a parent domain of it.';
        }

        // ponytail: a single label ("com", "test") is refused, but a multi-label public suffix
        // such as "co.uk" is not; browsers refuse those too. Add a public-suffix list if that bites.
        if (! str_contains($domain, '.')) {
            return 'A top-level domain such as "'.$domain.'" cannot hold passkeys.';
        }

        return null;
    }

    /**
     * Browsers only offer passkeys in a secure context: HTTPS, or a local address.
     */
    protected function warnIfPasskeysNeedHttps(): void
    {
        $url = parse_url((string) config('app.url'));

        if (! is_array($url) || ($url['scheme'] ?? '') !== 'http' || in_array($url['host'] ?? '', ['localhost', '127.0.0.1'], true)) {
            return;
        }

        $this->components->warn('APP_URL uses http://. Browsers only offer passkeys over HTTPS (or on localhost).');
    }

    /**
     * Users can't list or add passkeys until the passkeys table exists.
     */
    protected function warnIfPasskeysTableMissing(): void
    {
        try {
            $missing = ! Schema::hasTable('passkeys');
        } catch (Throwable) {
            // No database connection while configuring: nothing to check, so no hint.
            return;
        }

        if ($missing) {
            $this->components->warn('The passkeys table does not exist yet. Run `php artisan migrate` before users add a passkey.');
        }
    }

    private function normalizePasskeyDomain(string $domain): string
    {
        return strtolower(trim($domain));
    }

    private function appUrlHost(): string
    {
        return strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
    }
}
