<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use VmEngine\SynAuth\Console\Commands\Concerns\PromptsForPasskeys;
use VmEngine\SynAuth\Console\Commands\Concerns\RegistersCspDomains;
use VmEngine\SynAuth\Contracts\LoginFailureReasonEnum;
use VmEngine\SynAuth\Database\Seeders\SynAuthSeeder;
use VmEngine\SynAuth\Enums\LoginFailureReason;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Rules\StrongPasswordRule;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class SynAuthInstall extends Command
{
    use PromptsForPasskeys;
    use RegistersCspDomains;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synauth:install';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install Synapse Authentication Module';

    public function handle(): int
    {
        $this->components->info('Synapse Authentication Installation');
        $this->newLine();

        // Check if synapps directory exists
        if (! is_dir(synapps_path())) {
            $this->components->error('SynApps directory not found. Please run '
                .'`php artisan synapse:setup` first.');

            return 1;
        }

        if (file_exists(synapps_path('config/auth.json'))) {
            $this->components->error('auth.json file already exists. Run '
                .'`synauth:config` to update configuration or delete the '
                .'existing file to run installation again. Run '
                .'`synauth:dev-user` to create a dev user.');
        }

        // Create config directory if it doesn't exist
        $configPath = synapps_path('config');
        if (! File::exists($configPath)) {
            File::makeDirectory($configPath, 0755, true);
        }

        // Gather configuration
        $this->components->info('Configuration');
        $this->newLine();

        $override = confirm(
            label: 'Use Synapse Auth as default (standard "auth" middleware)?',
            default: true,
            hint: 'If yes, Laravel\'s auth middleware will use Synapse Auth'
        );

        $registration = confirm(
            label: 'Enable user registration?',
            default: true,
        );

        $emailVerification = confirm(
            label: 'Enable email verification?',
            default: true,
            hint: 'Requires users to verify their email before full access'
        );

        $autoLogin = confirm(
            label: 'Auto-login users after registration?',
            default: false,
            hint: 'If disabled, users must login manually after registering'
        );

        $twoFactor = confirm(
            label: 'Enable Two-Factor Authentication?',
            default: true,
        );

        // Email OTP configuration
        $emailOtp = $twoFactor ? confirm(
            label: 'Enable Email OTP (code sent via email)?',
            default: true,
            hint: 'Users receive verification codes via email'
        ) : false;

        // TOTP Authenticator configuration
        $totp = $twoFactor ? confirm(
            label: 'Enable Authenticator App (TOTP)?',
            default: true,
            hint: 'Users can use Google Authenticator, Authy, Microsoft Authenticator, etc.'
        ) : false;

        // TOTP Issuer Name
        $totpIssuer = $totp ? text(
            label: 'TOTP Issuer Name',
            default: config('app.name', 'My App'),
            hint: 'Shown in authenticator apps next to the account'
        ) : config('app.name', 'My App');

        // Backup Codes Count
        $backupCodesCount = $totp ? (int) text(
            label: 'Number of backup codes to generate',
            default: '8',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        ) : 8;

        // Passkeys (WebAuthn) — independent of 2FA; a verified passkey is both factors
        $passkeys = confirm(
            label: 'Enable passkey sign-in?',
            default: false,
            hint: 'Touch ID, Face ID, Windows Hello or a security key. Browsers only allow it over HTTPS.'
        );

        // Blank = APP_URL's host. Install runs the migrations itself, so no missing-table hint here.
        $passkeyDomain = '';
        if ($passkeys) {
            $passkeyDomain = $this->askPasskeyDomain('');
            $this->warnIfPasskeysNeedHttps();
        }

        $this->newLine();
        $this->components->info('Session 2FA Refresh');
        $this->newLine();

        $sessionRefreshEnabled = confirm(
            label: 'Force OTP re-verification on remember-me restored sessions?',
            default: false,
            hint: 'Even with remember-me, OTP is asked after the configured interval'
        );

        $sessionRefreshLayout = 'app';
        $sessionRefreshDevEnabled = true;
        $sessionRefreshDevInterval = 24;
        $sessionRefreshUsersEnabled = true;
        $sessionRefreshUsersInterval = 24;

        if ($sessionRefreshEnabled) {
            // Force email OTP on so every user has an OTP delivery path.
            $twoFactor = true;
            $emailOtp = true;
            $this->components->info('Email OTP has been auto-enabled to ensure all users have a delivery path.');

            $sessionRefreshLayout = $this->choice(
                'Layout for the session-refresh OTP challenge page',
                ['guest', 'app', 'frontend'],
                'app'
            );

            $sessionRefreshDevEnabled = confirm(
                label: 'Apply session refresh to dev role users?',
                default: true,
            );

            if ($sessionRefreshDevEnabled) {
                $sessionRefreshDevInterval = (int) text(
                    label: 'Dev refresh interval (hours, 0 = always)',
                    default: '24',
                    validate: fn ($value) => is_numeric($value) && $value >= 0 ? null : 'Must be non-negative',
                );
            }

            $sessionRefreshUsersEnabled = confirm(
                label: 'Apply session refresh to non-dev users?',
                default: true,
                hint: 'Email OTP fallback is used for users without TOTP'
            );

            if ($sessionRefreshUsersEnabled) {
                $sessionRefreshUsersInterval = (int) text(
                    label: 'User refresh interval (hours, 0 = always)',
                    default: '24',
                    validate: fn ($value) => is_numeric($value) && $value >= 0 ? null : 'Must be non-negative',
                );
            }
        }

        $this->newLine();
        $this->components->info('API Authentication');
        $this->newLine();

        $api2faEnabled = confirm(
            label: 'Enable 2FA for API authentication?',
            default: true,
            hint: 'When disabled, API clients skip the 2FA challenge even if the user has 2FA enabled'
        );

        $api2faRequireDev = $api2faEnabled ? confirm(
            label: 'Require 2FA for dev role users on API?',
            default: true,
            hint: 'Dev users will be forced through 2FA on API login when enabled'
        ) : false;

        $rememberMe = confirm(
            label: 'Enable remember me?',
            default: true,
        );

        $passwordReset = confirm(
            label: 'Enable password reset?',
            default: true,
        );

        $invitations = confirm(
            label: 'Allow inviting users by email?',
            default: true,
            hint: 'Admins can email a set-your-password link instead of typing a password for new users.'
        );

        $geoip = confirm(
            label: 'Show the country of sign-ins (GeoIP)?',
            default: false,
            hint: 'Login attempts, blocked IPs and activity logs. Best with a free MaxMind account (MAXMIND_ACCOUNT_ID / MAXMIND_LICENSE_KEY in .env).'
        );
        $geoipCloudflare = $geoip && confirm(
            label: 'Is this app served through Cloudflare?',
            default: false,
            hint: 'Then Cloudflare\'s CF-IPCountry header is trusted when there is no MaxMind file. Never enable this without Cloudflare: anyone can send that header.'
        );
        $geoipOnline = $geoip && confirm(
            label: 'Look up countries online (ipinfo.io) when there is no MaxMind file?',
            default: true,
            hint: 'Sends sign-in IP addresses to ipinfo.io; answers are cached for 30 days.'
        );

        $this->newLine();
        $this->components->info('Login Credential Mode');
        $this->newLine();

        $loginCredential = $this->choice(
            'Login credential type',
            ['email', 'username', 'both'],
            'email'
        );

        // Username configuration (only if username or both mode)
        $usernameConfig = [
            'min_length' => 3,
            'max_length' => 20,
            'pattern' => '^[a-zA-Z0-9._-]+$',
            'case_sensitive' => false,
        ];

        if (in_array($loginCredential, ['username', 'both'])) {
            $this->newLine();
            $this->components->info('Username Settings');
            $this->newLine();

            $usernameConfig['min_length'] = (int) text(
                label: 'Username minimum length',
                default: '3',
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );

            $usernameConfig['max_length'] = (int) text(
                label: 'Username maximum length',
                default: '20',
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );

            $usernameConfig['pattern'] = text(
                label: 'Username validation pattern (regex)',
                default: '^[a-zA-Z0-9._-]+$',
                hint: 'Regex pattern for valid usernames',
            );

            $usernameConfig['case_sensitive'] = confirm(
                label: 'Case-sensitive usernames?',
                default: false,
                hint: 'If false, usernames are stored and matched in lowercase'
            );
        }

        $this->newLine();
        $this->components->info('Security Settings');
        $this->newLine();

        $loginAttempts = (int) text(
            label: 'Max login attempts before blocking',
            default: '5',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $blockDuration = (int) text(
            label: 'Block duration in minutes',
            default: '30',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $ipBlockEnabled = confirm(
            label: 'Enable IP blocking after repeated failed logins?',
            default: true,
            hint: 'Blocks an IP that fails too often across any accounts'
        );

        $maxIpAttempts = 20;
        $ipBlockDuration = 30;

        if ($ipBlockEnabled) {
            $maxIpAttempts = (int) text(
                label: 'Max failed logins per IP before blocking',
                default: '20',
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
                hint: 'Keep higher than the per-user limit — offices often share one IP',
            );

            $ipBlockDuration = (int) text(
                label: 'IP block duration in minutes',
                default: '30',
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );
        }

        $devOtp = confirm(
            label: 'Require OTP for dev role users?',
            default: true,
            hint: 'Dev users will always need 2FA for security'
        );

        $otpExpiry = (int) text(
            label: 'OTP expiry time in minutes',
            default: '10',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $this->newLine();
        $this->components->info('Login Failure Reasons');
        $this->newLine();

        $loginFailureReasonEnum = text(
            label: 'Login failure reason enum class (FQCN)',
            default: LoginFailureReason::class,
            hint: 'Resolves login_attempts.failure_reason values to labels/colors. Point this at another '
                .'module\'s enum (e.g. the LDAP module\'s) if it defines additional reasons.',
            validate: fn ($value) => (enum_exists($value) && is_subclass_of($value, LoginFailureReasonEnum::class))
                ? null
                : 'Class must exist and implement VmEngine\SynAuth\Contracts\LoginFailureReasonEnum.',
        );

        $this->newLine();
        $this->components->info('Password Settings');
        $this->newLine();

        $strongerValidation = confirm(
            label: 'Enable stronger password validation?',
            default: false,
            hint: 'Rejects passwords containing the user\'s own field values or commonly used words',
        );

        if ($strongerValidation) {
            $checkFields = array_values(array_filter(array_map(
                'trim',
                explode(',', text(
                    label: 'Fields to check the password against (comma-separated)',
                    default: 'name, email, username',
                    hint: 'Password may not contain a word (4+ chars) from any of these user fields',
                )),
            )));

            $commonWords = array_values(array_filter(array_map(
                'trim',
                explode(',', text(
                    label: 'Commonly used words to block (comma-separated)',
                    default: implode(', ', StrongPasswordRule::DEFAULT_COMMON_WORDS),
                    hint: 'Password may not contain any of these words (4+ chars)',
                )),
            )));
        } else {
            $checkFields = ['name', 'email', 'username'];
            $commonWords = StrongPasswordRule::DEFAULT_COMMON_WORDS;
        }

        $passwordExpiryEnabled = confirm(
            label: 'Enable password expiry for all users?',
            default: false,
            hint: 'Users must set a new password every N days. Can also be enabled per user in the user form',
        );

        $passwordExpiryDays = (int) text(
            label: 'Expire passwords after how many days?',
            default: '90',
            validate: fn ($value) => ctype_digit((string) $value) && (int) $value > 0 ? null : 'Must be a positive whole number',
            hint: 'Also the default for users with per-user expiry enabled',
        );

        $this->newLine();
        $this->components->info('Session Settings');
        $this->newLine();

        $sessionLifetime = (int) text(
            label: 'Session lifetime in minutes',
            default: '120',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $expireOnClose = confirm(
            label: 'Expire session on browser close?',
            default: false,
        );

        $this->newLine();
        $this->components->info('Session Settings');
        $this->newLine();

        $overridePath = text(
            label: 'Override non backend auth route',
            default: '',
            required: false,
        );

        $backendPath = text(
            label: 'Backend route path prefix',
            default: '/apps',
            required: false,
        );

        $backendNamePrefix = text(
            label: 'Backend route name prefix',
            default: 'backend',
            required: false,
        );

        $devName = null;
        $devEmail = null;
        $devUsername = null;
        $devPassword = null;

        $this->newLine();
        $this->components->info('Dev User Setup');
        $this->newLine();

        $devName = text(
            label: 'Dev user name',
            default: 'Developer',
            required: true,
        );

        $devEmail = text(
            label: 'Dev user email',
            required: true,
            validate: fn ($value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Invalid email address',
        );

        $devUsername = text(
            label: 'Dev user username',
            default: 'vmdev',
            required: true,
            validate: fn ($value) => preg_match('/^[a-zA-Z0-9._-]+$/', $value) && strlen($value) >= 3
                ? null
                : 'Username must be at least 3 characters and contain only letters, numbers, dots, underscores, and dashes',
        );

        $devPassword = password(
            label: 'Dev user password',
            required: true,
            validate: function ($value) {
                if (strlen($value) < 8) {
                    return 'Password must be at least 8 characters';
                }
                if (! preg_match('/[A-Z]/', $value) || ! preg_match('/[a-z]/', $value)) {
                    return 'Password must contain both uppercase and lowercase letters';
                }
                if (! preg_match('/[0-9]/', $value)) {
                    return 'Password must contain at least one number';
                }
                if (! preg_match('/[^a-zA-Z0-9]/', $value)) {
                    return 'Password must contain at least one symbol';
                }

                return null;
            },
        );

        password(
            label: 'Confirm dev user password',
            required: true,
            validate: fn ($value) => $value === $devPassword ? null : 'Password confirmation does not match',
        );

        // Run migrations
        $this->newLine();
        $this->components->info('Running migrations...');

        $this->call('migrate', [
            '--path' => 'vendor/vm-engine/synapps-auth/database/migrations',
            '--force' => true,
        ]);

        // Run seeders
        $this->components->info('Seeding database...');
        $this->call('db:seed', [
            '--class' => SynAuthSeeder::class,
            '--force' => true,
        ]);

        if ($devUsername !== '' && $devEmail !== '') {
            // Create dev user
            $this->components->info('Creating dev user...');

            /** @var User $newDevUser */
            $newDevUser = User::create([
                'name' => $devName,
                'email' => $devEmail,
                'username' => $devUsername,
                'password' => $devPassword,
            ]);
            $newDevUser->email_verified_at = now();
            $newDevUser->save();

            // Assign dev role
            /** @var Role|null $devRole */
            $devRole = Role::where('slug', 'dev')->first();
            if ($devRole) {
                $newDevUser->roles()->attach($devRole->id);
                $this->components->info('Dev role assigned to user.');
            }
        }

        // Create auth config
        $authConfig = [
            'override_default_auth' => $override,
            'login_credential' => $loginCredential,
            'username' => $usernameConfig,
            'features' => [
                'registration' => $registration,
                'email_verification' => $emailVerification,
                'auto_login_after_registration' => $autoLogin,
                'two_factor' => $twoFactor,
                'email_otp' => $emailOtp,
                'totp' => $totp,
                'passkeys' => $passkeys,
                'remember_me' => $rememberMe,
                'password_reset' => $passwordReset,
                'invitations' => $invitations,
                'geoip' => $geoip,
            ],
            'passkeys' => [
                'rp_id' => $passkeyDomain,
            ],
            'invitations' => [
                'expiry_hours' => 48,
            ],
            'geoip' => [
                'cloudflare_header' => $geoipCloudflare,
                'online_lookup' => $geoipOnline,
                // Resolved from .env by synapps:config; the values never go into auth.json
                'maxmind' => [
                    'account_id' => 'env::MAXMIND_ACCOUNT_ID',
                    'license_key' => 'env::MAXMIND_LICENSE_KEY',
                ],
            ],
            'two_factor' => [
                'email_otp' => [
                    'enabled' => $emailOtp,
                    'expiry_minutes' => $otpExpiry,
                ],
                'totp' => [
                    'enabled' => $totp,
                    'issuer' => $totpIssuer,
                    'window' => 1,
                    'backup_codes_count' => $backupCodesCount,
                    'backup_code_length' => 8,
                ],
                'session_refresh' => [
                    'enabled' => $sessionRefreshEnabled,
                    'challenge_layout' => $sessionRefreshLayout,
                    'dev' => [
                        'enabled' => $sessionRefreshDevEnabled,
                        'interval_hours' => $sessionRefreshDevInterval,
                    ],
                    'users' => [
                        'enabled' => $sessionRefreshUsersEnabled,
                        'interval_hours' => $sessionRefreshUsersInterval,
                    ],
                ],
                'api' => [
                    'enabled' => $api2faEnabled,
                    'require_for_dev' => $api2faRequireDev,
                ],
            ],
            'security' => [
                'max_login_attempts' => $loginAttempts,
                'block_duration_minutes' => $blockDuration,
                'ip_block_enabled' => $ipBlockEnabled,
                'max_ip_login_attempts' => $maxIpAttempts,
                'ip_block_duration_minutes' => $ipBlockDuration,
                'require_2fa_for_dev' => $devOtp,
            ],
            'login_failure_reason_enum' => $loginFailureReasonEnum,
            'password' => [
                'stronger_validation' => $strongerValidation,
                'check_fields' => $checkFields,
                'common_words' => $commonWords,
                'expiry' => [
                    'enabled' => $passwordExpiryEnabled,
                    'days' => $passwordExpiryDays,
                ],
            ],
            'session' => [
                'lifetime' => $sessionLifetime,
                'expire_on_close' => $expireOnClose,
            ],
            'routes' => [
                'override_prefix' => $overridePath,
                'backend_prefix' => $backendPath,
                'backend_name_prefix' => $backendNamePrefix,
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

        // Save config
        $configFile = synapps_path('config/auth.json');
        $contents = json_encode($authConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $contents = $contents === false ? '' : $contents;
        File::put($configFile, $contents);

        $this->newLine();
        $this->components->info('Configuration saved to: '.$configFile);

        $this->ensureCspDomains();

        $this->call('synapps:config');

        $this->newLine();
        $this->components->success('✓ Synapse Authentication installed successfully!');
        $this->newLine();

        $this->components->info('Next steps:');
        $this->line('  • Run: php artisan synapps:discover');
        if ($geoip) {
            $this->line('  • GeoIP: set MAXMIND_ACCOUNT_ID and MAXMIND_LICENSE_KEY in .env, run php artisan synapps:config, then php artisan synauth:geoip-update');
        }
        if ($devUsername !== '' && $devEmail !== '') {
            $this->line('  • Dev user: '.$devEmail);
        }
        $this->newLine();

        return 0;
    }
}
