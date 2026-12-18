<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use VmEngine\Synapse\Services\ConfigDiff;
use VmEngine\SynAuth\Console\Commands\Concerns\PromptsForPasskeys;
use VmEngine\SynAuth\Console\Commands\Concerns\RegistersCspDomains;
use VmEngine\SynAuth\Contracts\LoginFailureReasonEnum;
use VmEngine\SynAuth\Enums\LoginFailureReason;
use VmEngine\SynAuth\Rules\StrongPasswordRule;
use VmEngine\SynAuth\Services\GeoIpDatabaseUpdater;
use VmEngine\SynAuth\Services\GeoIpService;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\text;

class SynAuthConfig extends Command
{
    use PromptsForPasskeys;
    use RegistersCspDomains;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synauth:config
        {--no-prompts : Update missing/changed configuration keys using default values}
        {--dev : Write only the changed values to auth.dev.json instead of auth.json}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update Synapse Authentication configuration';

    public function handle(): int
    {
        $this->components->info('Synapse Authentication Configuration Update');
        $this->newLine();

        // Check if synapps directory exists
        if (! is_dir(synapps_path())) {
            $this->components->error('SynApps directory not found. Please run `php artisan synapse:setup` first.');

            return 1;
        }

        // Create config directory if it doesn't exist
        $configPath = synapps_path('config');
        if (! File::exists($configPath)) {
            File::makeDirectory($configPath, 0755, true);
        }

        // Load current config or use defaults
        $configFile = synapps_path('config/auth.json');
        $currentConfig = File::exists($configFile)
            ? json_decode(File::get($configFile), true)
            : [];

        // Default configuration
        $defaults = $this->getDefaultConfig();

        // Merge current config with defaults (current config takes precedence)
        $config = array_replace_recursive($defaults, $currentConfig);

        // --dev: prompt against the effective (base + dev) config and only persist what changes.
        if ($this->option('dev')) {
            $config = ConfigDiff::merge($config, $this->devConfig());
        }
        $initialConfig = $config;

        // If --no-prompts flag is set, just merge and save
        if ($this->option('no-prompts')) {
            $this->components->info('Updating configuration with defaults (no prompts)...');
            $this->saveConfig($config, $initialConfig);
            $this->components->success('✓ Configuration updated successfully!');

            $this->call('synapps:config');

            return 0;
        }

        // Interactive prompts with current values as defaults
        $this->components->info('Authentication Features');
        $this->newLine();

        $config['override_default_auth'] = confirm(
            label: 'Use Synapse Auth as default (standard "auth" middleware)?',
            default: $config['override_default_auth'] ?? true,
            hint: 'If yes, Laravel\'s auth middleware will use Synapse Auth'
        );

        $config['features']['registration'] = confirm(
            label: 'Enable user registration?',
            default: $config['features']['registration'] ?? true,
        );

        $config['features']['email_verification'] = confirm(
            label: 'Enable email verification?',
            default: $config['features']['email_verification'] ?? true,
            hint: 'Requires users to verify their email before full access'
        );

        $config['features']['auto_login_after_registration'] = confirm(
            label: 'Auto-login users after registration?',
            default: $config['features']['auto_login_after_registration'] ?? false,
            hint: 'If disabled, users must login manually after registering'
        );

        $config['features']['two_factor'] = confirm(
            label: 'Enable Two-Factor Authentication?',
            default: $config['features']['two_factor'] ?? true,
        );

        // Email OTP configuration
        $config['features']['email_otp'] = $config['features']['two_factor'] ? confirm(
            label: 'Enable Email OTP (code sent via email)?',
            default: $config['features']['email_otp'] ?? true,
            hint: 'Users receive verification codes via email'
        ) : false;

        // TOTP Authenticator configuration
        $config['features']['totp'] = $config['features']['two_factor'] ? confirm(
            label: 'Enable Authenticator App (TOTP)?',
            default: $config['features']['totp'] ?? true,
            hint: 'Users can use Google Authenticator, Authy, Microsoft Authenticator, etc.'
        ) : false;

        if ($config['features']['totp']) {
            $config['two_factor']['totp']['issuer'] = text(
                label: 'TOTP Issuer Name',
                default: $config['two_factor']['totp']['issuer'] ?? config('app.name', 'My App'),
                hint: 'Shown in authenticator apps next to the account'
            );

            $config['two_factor']['totp']['backup_codes_count'] = (int) text(
                label: 'Number of backup codes to generate',
                default: (string) ($config['two_factor']['totp']['backup_codes_count'] ?? 8),
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );
        }

        $config['features']['passkeys'] = confirm(
            label: 'Enable passkey sign-in?',
            default: $config['features']['passkeys'] ?? false,
            hint: 'Touch ID, Face ID, Windows Hello or a security key. Browsers only allow it over HTTPS.'
        );

        if ($config['features']['passkeys']) {
            $config['passkeys']['rp_id'] = $this->askPasskeyDomain((string) ($config['passkeys']['rp_id'] ?? ''));
            $this->warnIfPasskeysNeedHttps();
            $this->warnIfPasskeysTableMissing();
        }

        // Sync enabled flags into two_factor section
        $config['two_factor']['email_otp']['enabled'] = $config['features']['email_otp'];
        $config['two_factor']['totp']['enabled'] = $config['features']['totp'];

        $this->newLine();
        $this->components->info('Session 2FA Refresh');
        $this->newLine();

        $config['two_factor']['session_refresh']['enabled'] = confirm(
            label: 'Force OTP re-verification on remember-me restored sessions?',
            default: $config['two_factor']['session_refresh']['enabled'] ?? false,
            hint: 'Even with remember-me, OTP is asked after the configured interval'
        );

        if ($config['two_factor']['session_refresh']['enabled']) {
            // Force email OTP on so every user has an OTP delivery path.
            $config['features']['two_factor'] = true;
            $config['features']['email_otp'] = true;
            $config['two_factor']['email_otp']['enabled'] = true;
            $this->components->info('Email OTP has been auto-enabled to ensure all users have a delivery path.');

            $config['two_factor']['session_refresh']['challenge_layout'] = $this->choice(
                'Layout for the session-refresh OTP challenge page',
                ['guest', 'app', 'frontend'],
                $config['two_factor']['session_refresh']['challenge_layout'] ?? 'app'
            );

            $config['two_factor']['session_refresh']['dev']['enabled'] = confirm(
                label: 'Apply session refresh to dev role users?',
                default: $config['two_factor']['session_refresh']['dev']['enabled'] ?? true,
            );

            if ($config['two_factor']['session_refresh']['dev']['enabled']) {
                $config['two_factor']['session_refresh']['dev']['interval_hours'] = (int) text(
                    label: 'Dev refresh interval (hours, 0 = always)',
                    default: (string) ($config['two_factor']['session_refresh']['dev']['interval_hours'] ?? 24),
                    validate: fn ($value) => is_numeric($value) && $value >= 0 ? null : 'Must be non-negative',
                );
            }

            $config['two_factor']['session_refresh']['users']['enabled'] = confirm(
                label: 'Apply session refresh to non-dev users?',
                default: $config['two_factor']['session_refresh']['users']['enabled'] ?? true,
                hint: 'Email OTP fallback is used for users without TOTP'
            );

            if ($config['two_factor']['session_refresh']['users']['enabled']) {
                $config['two_factor']['session_refresh']['users']['interval_hours'] = (int) text(
                    label: 'User refresh interval (hours, 0 = always)',
                    default: (string) ($config['two_factor']['session_refresh']['users']['interval_hours'] ?? 24),
                    validate: fn ($value) => is_numeric($value) && $value >= 0 ? null : 'Must be non-negative',
                );
            }
        }

        $this->newLine();
        $this->components->info('API Authentication');
        $this->newLine();

        $config['two_factor']['api']['enabled'] = confirm(
            label: 'Enable 2FA for API authentication?',
            default: $config['two_factor']['api']['enabled'] ?? true,
            hint: 'When disabled, API clients skip the 2FA challenge even if the user has 2FA enabled'
        );

        $config['two_factor']['api']['require_for_dev'] = $config['two_factor']['api']['enabled'] ? confirm(
            label: 'Require 2FA for dev role users on API?',
            default: $config['two_factor']['api']['require_for_dev'] ?? true,
            hint: 'Dev users will be forced through 2FA on API login when enabled'
        ) : false;

        $config['features']['remember_me'] = confirm(
            label: 'Enable remember me?',
            default: $config['features']['remember_me'] ?? true,
        );

        $config['features']['password_reset'] = confirm(
            label: 'Enable password reset?',
            default: $config['features']['password_reset'] ?? true,
        );

        $config['features']['invitations'] = confirm(
            label: 'Allow inviting users by email?',
            default: $config['features']['invitations'] ?? false,
            hint: 'Admins can email a set-your-password link instead of typing a password for new users.'
        );

        $config['features']['geoip'] = confirm(
            label: 'Show the country of sign-ins (GeoIP)?',
            default: $config['features']['geoip'] ?? false,
            hint: 'Login attempts, blocked IPs and activity logs. Best with a free MaxMind account (MAXMIND_ACCOUNT_ID / MAXMIND_LICENSE_KEY in .env).'
        );

        if ($config['features']['geoip']) {
            $config['geoip']['cloudflare_header'] = confirm(
                label: 'Is this app served through Cloudflare?',
                default: $config['geoip']['cloudflare_header'] ?? false,
                hint: 'Then Cloudflare\'s CF-IPCountry header is trusted when there is no MaxMind file. Never enable this without Cloudflare: anyone can send that header.'
            );
            $config['geoip']['online_lookup'] = confirm(
                label: 'Look up countries online (ipinfo.io) when there is no MaxMind file?',
                default: $config['geoip']['online_lookup'] ?? true,
                hint: 'Sends sign-in IP addresses to ipinfo.io; answers are cached for 30 days.'
            );
            $this->hintGeoIpSetup();
        }

        $this->newLine();
        $this->components->info('Login Credential Mode');
        $this->newLine();

        $loginCredential = $this->choice(
            'Login credential type',
            ['email', 'username', 'both'],
            $config['login_credential'] ?? 'email'
        );
        $config['login_credential'] = $loginCredential;

        // Username configuration (only if username or both mode)
        if (in_array($loginCredential, ['username', 'both'])) {
            $this->newLine();
            $this->components->info('Username Settings');
            $this->newLine();

            $config['username']['min_length'] = (int) text(
                label: 'Username minimum length',
                default: (string) ($config['username']['min_length'] ?? 3),
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );

            $config['username']['max_length'] = (int) text(
                label: 'Username maximum length',
                default: (string) ($config['username']['max_length'] ?? 20),
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );

            $config['username']['pattern'] = text(
                label: 'Username validation pattern (regex)',
                default: $config['username']['pattern'] ?? '^[a-zA-Z0-9._-]+$',
                hint: 'Regex pattern for valid usernames',
            );

            $config['username']['case_sensitive'] = confirm(
                label: 'Case-sensitive usernames?',
                default: $config['username']['case_sensitive'] ?? false,
                hint: 'If false, usernames are stored and matched in lowercase'
            );
        }

        $this->newLine();
        $this->components->info('Security Settings');
        $this->newLine();

        $config['security']['max_login_attempts'] = (int) text(
            label: 'Max login attempts before blocking',
            default: (string) ($config['security']['max_login_attempts'] ?? 5),
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $config['security']['block_duration_minutes'] = (int) text(
            label: 'Block duration in minutes',
            default: (string) ($config['security']['block_duration_minutes'] ?? 30),
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $config['security']['ip_block_enabled'] = confirm(
            label: 'Enable IP blocking after repeated failed logins?',
            default: $config['security']['ip_block_enabled'] ?? true,
            hint: 'Blocks an IP that fails too often across any accounts'
        );

        if ($config['security']['ip_block_enabled']) {
            $config['security']['max_ip_login_attempts'] = (int) text(
                label: 'Max failed logins per IP before blocking',
                default: (string) ($config['security']['max_ip_login_attempts'] ?? 20),
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
                hint: 'Keep higher than the per-user limit — offices often share one IP',
            );

            $config['security']['ip_block_duration_minutes'] = (int) text(
                label: 'IP block duration in minutes',
                default: (string) ($config['security']['ip_block_duration_minutes'] ?? 30),
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );
        }

        $config['security']['require_2fa_for_dev'] = confirm(
            label: 'Require 2FA for dev role users?',
            default: $config['security']['require_2fa_for_dev'] ?? true,
            hint: 'Dev users will always need 2FA for security'
        );

        $config['security']['otp_expiry_minutes'] = (int) text(
            label: 'OTP expiry time in minutes',
            default: (string) ($config['security']['otp_expiry_minutes'] ?? 10),
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $this->newLine();
        $this->components->info('Login Failure Reasons');
        $this->newLine();

        $config['login_failure_reason_enum'] = text(
            label: 'Login failure reason enum class (FQCN)',
            default: $config['login_failure_reason_enum'] ?? LoginFailureReason::class,
            hint: 'Resolves login_attempts.failure_reason values to labels/colors. Point this at another '
                .'module\'s enum (e.g. the LDAP module\'s) if it defines additional reasons.',
            validate: fn ($value) => (enum_exists($value) && is_subclass_of($value, LoginFailureReasonEnum::class))
                ? null
                : 'Class must exist and implement VmEngine\SynAuth\Contracts\LoginFailureReasonEnum.',
        );

        $this->newLine();
        $this->components->info('Password Settings');
        $this->newLine();

        $config['password']['stronger_validation'] = confirm(
            label: 'Enable stronger password validation?',
            default: $config['password']['stronger_validation'] ?? false,
            hint: 'Rejects passwords containing the user\'s own field values or commonly used words',
        );

        if ($config['password']['stronger_validation']) {
            $config['password']['check_fields'] = array_values(array_filter(array_map(
                'trim',
                explode(',', text(
                    label: 'Fields to check the password against (comma-separated)',
                    default: implode(', ', $config['password']['check_fields'] ?? ['name', 'email', 'username']),
                    hint: 'Password may not contain a word (4+ chars) from any of these user fields',
                )),
            )));

            $config['password']['common_words'] = array_values(array_filter(array_map(
                'trim',
                explode(',', text(
                    label: 'Commonly used words to block (comma-separated)',
                    default: implode(', ', $config['password']['common_words'] ?? StrongPasswordRule::DEFAULT_COMMON_WORDS),
                    hint: 'Password may not contain any of these words (4+ chars)',
                )),
            )));
        } else {
            $config['password']['check_fields'] ??= ['name', 'email', 'username'];
            $config['password']['common_words'] ??= StrongPasswordRule::DEFAULT_COMMON_WORDS;
        }

        $config['password']['expiry']['enabled'] = confirm(
            label: 'Enable password expiry for all users?',
            default: $config['password']['expiry']['enabled'] ?? false,
            hint: 'Users must set a new password every N days. Can also be enabled per user in the user form',
        );

        $config['password']['expiry']['days'] = (int) text(
            label: 'Expire passwords after how many days?',
            default: (string) ($config['password']['expiry']['days'] ?? 90),
            validate: fn ($value) => ctype_digit((string) $value) && (int) $value > 0 ? null : 'Must be a positive whole number',
            hint: 'Also the default for users with per-user expiry enabled',
        );

        $this->newLine();
        $this->components->info('Session Settings');
        $this->newLine();

        $config['session']['lifetime'] = (int) text(
            label: 'Session lifetime in minutes',
            default: (string) ($config['session']['lifetime'] ?? 120),
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $config['session']['expire_on_close'] = confirm(
            label: 'Expire session on browser close?',
            default: $config['session']['expire_on_close'] ?? false,
        );

        $this->newLine();
        $this->components->info('Route Settings');
        $this->newLine();

        $config['routes']['override_prefix'] = text(
            label: 'Override non backend auth route prefix',
            default: $config['routes']['override_prefix'] ?? '',
            required: false,
        );

        $config['routes']['backend_prefix'] = text(
            label: 'Backend route path prefix',
            default: $config['routes']['backend_prefix'] ?? '/apps',
            required: false,
        );

        $config['routes']['backend_name_prefix'] = text(
            label: 'Backend route name prefix',
            default: $config['routes']['backend_name_prefix'] ?? 'backend',
            required: false,
        );

        $this->newLine();
        $this->components->info('OTP Protection Settings');
        $this->newLine();

        $config['otp_protection']['default_remember_minutes'] = (int) text(
            label: 'Default OTP remember duration (minutes)',
            default: (string) ($config['otp_protection']['default_remember_minutes'] ?? 15),
            hint: 'How long to remember OTP verification before asking again (0 = always ask)',
            validate: fn ($value) => is_numeric($value) && $value >= 0 ? null : 'Must be a non-negative number',
        );

        $config['otp_protection']['token_ttl'] = (int) text(
            label: 'Action verification token TTL (seconds)',
            default: (string) ($config['otp_protection']['token_ttl'] ?? 120),
            hint: 'How long a one-time action verification token remains valid',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $config['otp_protection']['email_fallback'] = confirm(
            label: 'Allow email OTP as fallback for users without 2FA?',
            default: $config['otp_protection']['email_fallback'] ?? true,
            hint: 'If enabled, users without TOTP can still be challenged via email OTP'
        );

        $challengeLayout = $this->choice(
            'OTP challenge page layout',
            ['guest', 'app', 'frontend'],
            $config['otp_protection']['challenge_layout'] ?? 'guest'
        );
        $config['otp_protection']['challenge_layout'] = $challengeLayout;

        // Save config
        $this->saveConfig($config, $initialConfig);

        $this->newLine();
        $this->components->success('✓ Configuration updated successfully!');
        $this->newLine();

        $this->call('synapps:config');

        return 0;
    }

    /**
     * Get default configuration.
     *
     * @return array<string, mixed>
     */
    protected function getDefaultConfig(): array
    {
        return [
            'override_default_auth' => true,
            'login_credential' => 'email',
            'username' => [
                'min_length' => 3,
                'max_length' => 20,
                'pattern' => '^[a-zA-Z0-9._-]+$',
                'case_sensitive' => false,
            ],
            'features' => [
                'registration' => true,
                'email_verification' => true,
                'auto_login_after_registration' => false,
                'two_factor' => true,
                'email_otp' => true,
                'totp' => true,
                'passkeys' => false,
                'remember_me' => true,
                'password_reset' => true,
                'invitations' => false,
                'geoip' => false,
            ],
            'passkeys' => [
                // Blank = APP_URL's host. A parent domain shares passkeys across its subdomains.
                'rp_id' => '',
            ],
            'invitations' => [
                // How long an invitation link works (InvitationService)
                'expiry_hours' => 48,
            ],
            'geoip' => [
                'cloudflare_header' => false,
                'online_lookup' => false,
                // Resolved from .env by synapps:config; the values never go into auth.json
                'maxmind' => [
                    'account_id' => 'env::MAXMIND_ACCOUNT_ID',
                    'license_key' => 'env::MAXMIND_LICENSE_KEY',
                ],
            ],
            'two_factor' => [
                'email_otp' => [
                    'enabled' => true,
                ],
                'totp' => [
                    'enabled' => true,
                    'issuer' => 'My App',
                    'window' => 1,
                    'backup_codes_count' => 8,
                    'backup_code_length' => 8,
                ],
                'session_refresh' => [
                    'enabled' => false,
                    'challenge_layout' => 'app',
                    'dev' => [
                        'enabled' => true,
                        'interval_hours' => 24,
                    ],
                    'users' => [
                        'enabled' => true,
                        'interval_hours' => 24,
                    ],
                ],
                'api' => [
                    'enabled' => true,
                    'require_for_dev' => true,
                ],
            ],
            'security' => [
                'max_login_attempts' => 5,
                'block_duration_minutes' => 30,
                'ip_block_enabled' => true,
                'max_ip_login_attempts' => 20,
                'ip_block_duration_minutes' => 30,
                'require_2fa_for_dev' => true,
                'otp_expiry_minutes' => 10,
            ],
            'login_failure_reason_enum' => LoginFailureReason::class,
            'password' => [
                'stronger_validation' => false,
                'check_fields' => ['name', 'email', 'username'],
                'common_words' => StrongPasswordRule::DEFAULT_COMMON_WORDS,
                'expiry' => [
                    'enabled' => false,
                    'days' => 90,
                ],
            ],
            'session' => [
                'lifetime' => 120,
                'expire_on_close' => false,
            ],
            'routes' => [
                'override_prefix' => '',
                'backend_prefix' => '/apps',
                'backend_name_prefix' => 'backend',
                'after_login' => 'home.dashboard',
                'after_login_frontend' => 'home.landing',
                'after_logout' => 'home.landing',
                'middleware' => ['web'],
            ],
            'otp_protection' => [
                'default_remember_minutes' => 15,
                'token_ttl' => 120,
                'email_fallback' => true,
                'challenge_layout' => 'guest',
            ],
        ];
    }

    /**
     * Save configuration to file. With --dev only the values that differ from
     * $initialConfig are merged into auth.dev.json; auth.json is left untouched.
     *
     * @param  array<mixed>  $config
     * @param  array<mixed>  $initialConfig
     */
    protected function saveConfig(array $config, array $initialConfig): void
    {
        if ($this->option('dev')) {
            $changed = ConfigDiff::writeDev($this->devConfigFile(), $config, $initialConfig);
            $this->components->info($changed === []
                ? 'No changes — auth.dev.json left untouched.'
                : 'Changed values saved to: '.$this->devConfigFile());
        } else {
            $configFile = synapps_path('config/auth.json');
            $contents = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $contents = $contents === false ? '' : $contents;
            File::put($configFile, $contents);
            $this->components->info('Configuration saved to: '.$configFile);
        }

        $this->ensureCspDomains();
    }

    protected function devConfigFile(): string
    {
        return synapps_path('config/auth.dev.json');
    }

    /**
     * @return array<mixed>
     */
    protected function devConfig(): array
    {
        return File::exists($this->devConfigFile()) ? read_json_file($this->devConfigFile()) : [];
    }

    /**
     * Tell the admin what GeoIP still needs: credentials in .env, or a first download.
     */
    private function hintGeoIpSetup(): void
    {
        if (! app(GeoIpDatabaseUpdater::class)->hasCredentials()) {
            $this->components->info('For the MaxMind file: set MAXMIND_ACCOUNT_ID and MAXMIND_LICENSE_KEY in .env, run php artisan synapps:config, then php artisan synauth:geoip-update.');
        } elseif (! app(GeoIpService::class)->hasDatabase()) {
            $this->components->warn('MaxMind credentials are set but the database has not been downloaded yet. Run php artisan synauth:geoip-update.');
        }
    }
}
