<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands\Concerns;

use Illuminate\Support\Facades\File;

/**
 * Idempotently registers a package's external CDN hosts (here: reCAPTCHA,
 * the default avatar generator) into the app-level `csp` block of
 * `synapps/config/apps.json`, consumed by `vm-engine/synapse`'s
 * `SecureHeaders` middleware.
 *
 * Follows the same "commands own their config, never hand-edit the JSON"
 * convention used for `auth.json` itself — `apps.json`'s `csp` block is
 * owned by `vm-engine/synapse`, but the domains below are only needed
 * because this package (`synapps-auth`) loads them, so the package's own
 * install/config commands are responsible for adding them.
 */
trait RegistersCspDomains
{
    /**
     * Directive => domains required by this package's features. Other
     * packages reusing this trait override it with their own hosts.
     *
     * @return array<string, array<int, string>>
     */
    protected function requiredCspDomains(): array
    {
        return [
            // reCAPTCHA: api.js loader (google.com) + its code (gstatic.com),
            // and the challenge iframe (google.com / recaptcha.google.com).
            'script_src' => ['https://www.google.com', 'https://www.gstatic.com'],
            'frame_src' => ['https://www.google.com', 'https://recaptcha.google.com'],
            // Default avatar generator (User::defaultAvatarUrl()).
            'img_src' => ['https://ui-avatars.com'],
        ];
    }

    /**
     * Add this package's required CSP domains to `apps.json` if missing.
     * Safe to call on every `synauth:install`/`synauth:config` run —
     * never duplicates entries, never touches domains added for other
     * purposes.
     */
    protected function ensureCspDomains(): void
    {
        $appsConfigFile = synapps_path('config/apps.json');

        if (! File::exists($appsConfigFile)) {
            // apps.json not set up yet (synapse not installed/configured) — nothing to merge into.
            return;
        }

        $appsConfig = json_decode(File::get($appsConfigFile), true) ?? [];
        $appsConfig['csp'] ??= [];
        foreach (['script_src', 'style_src', 'font_src', 'img_src', 'connect_src', 'frame_src', 'media_src'] as $directive) {
            $appsConfig['csp'][$directive] ??= [];
        }

        $changed = false;
        foreach ($this->requiredCspDomains() as $directive => $domains) {
            foreach ($domains as $domain) {
                if (! in_array($domain, $appsConfig['csp'][$directive], true)) {
                    $appsConfig['csp'][$directive][] = $domain;
                    $changed = true;
                }
            }
        }

        if (! $changed) {
            return;
        }

        $contents = json_encode($appsConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $contents = $contents === false ? '' : $contents;
        File::put($appsConfigFile, $contents);
        $this->components->info('Added required domains to the apps.json CSP allowlist.');
    }
}
