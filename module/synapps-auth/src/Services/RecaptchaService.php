<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Exception;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecaptchaService
{
    // private const CONFIG_GROUP = 'auth.recaptcha';

    private const GOOGLE_VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    /**
     * Check if reCAPTCHA is enabled globally.
     */
    public function isEnabled(): bool
    {
        return dbconf('auth.recaptcha.enabled', '0') === '1';
    }

    /**
     * Check if reCAPTCHA is enabled for specific page.
     */
    public function isEnabledForPage(string $page): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $pages = json_decode(dbconf('auth.recaptcha.pages', '[]'), true);

        return in_array($page, $pages);
    }

    /**
     * Get reCAPTCHA version (v2 or v3).
     */
    public function getVersion(): string
    {
        return dbconf('auth.recaptcha.version', 'v2');
    }

    /**
     * Get site key for frontend.
     */
    public function getSiteKey(): string
    {
        return dbconf('auth.recaptcha.site_key', '');
    }

    /**
     * Get decrypted secret key.
     */
    protected function getSecretKey(): string
    {
        $encrypted = dbconf('auth.recaptcha.secret_key', '');

        if (empty($encrypted)) {
            return '';
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (Exception $e) {
            Log::error('Failed to decrypt reCAPTCHA secret key', [
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Verify reCAPTCHA token with Google API.
     *
     * @return array<string, mixed>
     */
    public function verify(string $token, ?string $remoteIp = null): array
    {
        $secretKey = $this->getSecretKey();

        if (empty($secretKey)) {
            return [
                'success' => false,
                'message' => 'reCAPTCHA not configured',
                'score' => null,
                'action' => null,
            ];
        }

        try {
            $response = Http::asForm()->timeout(10)->post(self::GOOGLE_VERIFY_URL, [
                'secret' => $secretKey,
                'response' => $token,
                'remoteip' => $remoteIp ?? request()->ip(),
            ]);

            if (! $response->successful()) {
                return [
                    'success' => false,
                    'message' => 'reCAPTCHA verification request failed',
                    'score' => null,
                    'action' => null,
                ];
            }

            $data = $response->json();

            // v2 response
            if ($this->getVersion() === 'v2') {
                return [
                    'success' => $data['success'] ?? false,
                    'message' => $data['success'] ? 'Verification successful' : ($data['error-codes'][0] ?? 'Verification failed'),
                    'score' => null,
                    'action' => null,
                ];
            }

            // v3 response
            $score = $data['score'] ?? 0;
            $threshold = $this->getV3Threshold();

            return [
                'success' => ($data['success'] ?? false) && ($score >= $threshold),
                'message' => $score >= $threshold ? 'Verification successful' : 'Score too low',
                'score' => $score,
                'action' => $data['action'] ?? null,
            ];
        } catch (Exception $e) {
            Log::error('reCAPTCHA verification exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Verification error: '.$e->getMessage(),
                'score' => null,
                'action' => null,
            ];
        }
    }

    /**
     * Get v3 threshold score.
     */
    public function getV3Threshold(): float
    {
        return (float) dbconf('auth.recaptcha.v3_threshold', '0.5');
    }

    /**
     * Get all configuration.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return [
            'enabled' => $this->isEnabled(),
            'version' => $this->getVersion(),
            'site_key' => $this->getSiteKey(),
            'secret_key_set' => ! empty($this->getSecretKey()),
            'v3_threshold' => $this->getV3Threshold(),
            'pages' => json_decode(dbconf('auth.recaptcha.pages', '[]'), true),
        ];
    }

    /**
     * Update configuration.
     *
     * @param  array<string, mixed>  $config
     */
    public function updateConfig(array $config): bool
    {
        try {
            // Update enabled
            if (isset($config['enabled'])) {
                dbconf(['auth.recaptcha.enabled' => $config['enabled'] ? '1' : '0']);
            }

            // Update version
            if (isset($config['version']) && in_array($config['version'], ['v2', 'v3'])) {
                dbconf(['auth.recaptcha.version' => $config['version']]);
            }

            // Update site key
            if (isset($config['site_key'])) {
                dbconf(['auth.recaptcha.site_key' => $config['site_key']]);
            }

            // Update secret key (encrypt)
            if (isset($config['secret_key']) && ! empty($config['secret_key'])) {
                $encrypted = Crypt::encryptString($config['secret_key']);
                dbconf(['auth.recaptcha.secret_key' => $encrypted]);
            }

            // Update v3 threshold
            if (isset($config['v3_threshold'])) {
                $threshold = max(0.0, min(1.0, (float) $config['v3_threshold']));
                dbconf(['auth.recaptcha.v3_threshold' => (string) $threshold]);
            }

            // Update pages
            if (isset($config['pages']) && is_array($config['pages'])) {
                dbconf(['auth.recaptcha.pages' => json_encode($config['pages'])]);
            }

            return true;
        } catch (Exception $e) {
            Log::error('Failed to update reCAPTCHA config', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
