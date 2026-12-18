<?php

declare(strict_types=1);

namespace VmEngine\SynAuth;

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;
use VmEngine\SynAuth\Components\Country;
use VmEngine\SynAuth\Components\RecaptchaWidget;
use VmEngine\SynAuth\Console\Commands\CleanExpiredTokensCommand;
use VmEngine\SynAuth\Console\Commands\GeoIpUpdateCommand;
use VmEngine\SynAuth\Console\Commands\PermissionDiffCommand;
use VmEngine\SynAuth\Console\Commands\SynAuthConfig;
use VmEngine\SynAuth\Console\Commands\SynAuthDevUser;
use VmEngine\SynAuth\Console\Commands\SynAuthInstall;
use VmEngine\SynAuth\Http\Middleware\Api\CheckPermission;
use VmEngine\SynAuth\Http\Middleware\Api\CheckRole;
use VmEngine\SynAuth\Http\Middleware\Api\CheckTokenExpiry;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
use VmEngine\SynAuth\Http\Middleware\Authenticate;
use VmEngine\SynAuth\Http\Middleware\BackendAccess;
use VmEngine\SynAuth\Http\Middleware\BlockWhileImpersonating;
use VmEngine\SynAuth\Http\Middleware\HasRole;
use VmEngine\SynAuth\Http\Middleware\OtpProtect;
use VmEngine\SynAuth\Http\Middleware\Permission;
use VmEngine\SynAuth\Http\Middleware\Refresh2FA;
use VmEngine\SynAuth\Http\Middleware\RequirePasswordChange;
use VmEngine\SynAuth\Livewire\AcceptInvitation;
use VmEngine\SynAuth\Livewire\ActivityMetadataViewer;
use VmEngine\SynAuth\Livewire\Backend\ActivityLogViewer;
use VmEngine\SynAuth\Livewire\Backend\ApiUserForm;
use VmEngine\SynAuth\Livewire\Backend\ApiUserList;
use VmEngine\SynAuth\Livewire\Backend\BlockedLoginsList;
use VmEngine\SynAuth\Livewire\Backend\LoginAttemptsList;
use VmEngine\SynAuth\Livewire\Backend\RoleCreate;
use VmEngine\SynAuth\Livewire\Backend\RoleEdit;
use VmEngine\SynAuth\Livewire\Backend\RoleList;
use VmEngine\SynAuth\Livewire\Backend\RolePermissions;
use VmEngine\SynAuth\Livewire\Backend\Settings;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Livewire\Backend\UserPasskeys;
use VmEngine\SynAuth\Livewire\ForgotPassword;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Livewire\OtpChallenge;
use VmEngine\SynAuth\Livewire\OtpVerifyAction;
use VmEngine\SynAuth\Livewire\Profile\ActivityLog;
use VmEngine\SynAuth\Livewire\Profile\EditProfile;
use VmEngine\SynAuth\Livewire\Profile\Passkeys;
use VmEngine\SynAuth\Livewire\Profile\Security;
use VmEngine\SynAuth\Livewire\Register;
use VmEngine\SynAuth\Livewire\ResetPassword;
use VmEngine\SynAuth\Livewire\TwoFactorSettings;
use VmEngine\SynAuth\Livewire\VerifyEmail;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Resources\CanAccessResourceAuthorizer;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\ComponentResolver;
use VmEngine\SynAuth\Services\ExtensionManager;
use VmEngine\SynAuth\Services\GeoIpDatabaseUpdater;
use VmEngine\SynAuth\Services\GeoIpService;
use VmEngine\SynAuth\Services\ImpersonationService;
use VmEngine\SynAuth\Services\OtpProtectionService;

class SynAuthServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any package services.
     */
    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'synauth');

        // Load translations
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'synauth');

        // Configure guest middleware redirect
        $this->configureGuestRedirect();

        // Register Livewire Full Page Components
        $this->registerLivewireComponents();

        // Register Laravel Components
        $this->registerLaravelComponents();

        // Register custom middleware
        $this->registerMiddleware();

        // Register custom routes
        $this->registerRoutes();

        // MaxMind's GeoLite2 licence asks for data no older than 30 days
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('synauth:geoip-update')
                ->weekly()
                ->withoutOverlapping()
                ->when(fn (): bool => app(GeoIpService::class)->isEnabled() && app(GeoIpDatabaseUpdater::class)->hasCredentials());
        });

        // Register Blade directives
        $this->registerBladeDirectives();

        // Configure rate limiting
        $this->configureRateLimiting();

        Sanctum::usePersonalAccessTokenModel(ApiToken::class);
    }

    /**
     * Register any package services.
     */
    public function register(): void
    {
        // Merge package config
        $this->mergeConfigFrom(__DIR__.'/../config/synapps-auth.php', 'synapps.auth');

        // Synapse resources (synapse 4.1+) check their permissions through $user->can(). Guarded so
        // older synapse versions without the contract keep working.
        if (interface_exists(ResourceAuthorizer::class)) {
            $this->app->bind(ResourceAuthorizer::class, CanAccessResourceAuthorizer::class);
        }

        // Register commands
        $this->commands([
            SynAuthInstall::class,
            SynAuthDevUser::class,
            CleanExpiredTokensCommand::class,
            SynAuthConfig::class,
            PermissionDiffCommand::class,
            GeoIpUpdateCommand::class,
        ]);

        // Override auth user model
        config([
            'auth.providers.users.model' => User::class,
        ]);

        // Register SynAuth facade
        $this->app->singleton('synauth', function ($app) {
            return $app->make(AuthService::class);
        });

        // One GeoIP lookup per IP per request (attempt + activity + block share it)
        $this->app->scoped(GeoIpService::class);

        // Register Extension Manager (singleton)
        $this->app->singleton('synauth.extension', function () {
            return new ExtensionManager;
        });

        // Register Component Resolver (singleton)
        $this->app->singleton(ComponentResolver::class);

        // Register OTP Protection Service (singleton)
        $this->app->singleton(OtpProtectionService::class);
    }

    protected function registerLivewireComponents(): void
    {
        $resolver = $this->app->make(ComponentResolver::class);

        // Livewire v4: Use 'synauth-' prefix (not 'synauth::' namespace) for component names.
        // The '::' namespace separator triggers v4 Finder's namespace-only resolution path,
        // which bypasses explicit component registration. Hyphen prefix avoids this.
        Livewire::component('synauth-login', $resolver->resolve(Login::class));
        Livewire::component('synauth-register', $resolver->resolve(Register::class));
        Livewire::component('synauth-verify-email', $resolver->resolve(VerifyEmail::class));
        Livewire::component('synauth-forgot-password', $resolver->resolve(ForgotPassword::class));
        Livewire::component('synauth-reset-password', $resolver->resolve(ResetPassword::class));
        Livewire::component('synauth-accept-invitation', $resolver->resolve(AcceptInvitation::class));
        Livewire::component('synauth-two-factor-settings', $resolver->resolve(TwoFactorSettings::class));
        Livewire::component('synauth-role-list', $resolver->resolve(RoleList::class));
        Livewire::component('synauth-role-create', $resolver->resolve(RoleCreate::class));
        Livewire::component('synauth-role-edit', $resolver->resolve(RoleEdit::class));
        Livewire::component('synauth-role-permissions', $resolver->resolve(RolePermissions::class));
        Livewire::component('synauth-backend.user-list', $resolver->resolve(UserList::class));
        Livewire::component('synauth-backend.user-form', $resolver->resolve(UserForm::class));
        Livewire::component('synauth-backend.user-passkeys', $resolver->resolve(UserPasskeys::class));
        Livewire::component('synauth-backend.activity-log-viewer', $resolver->resolve(ActivityLogViewer::class));
        Livewire::component('synauth-backend.login-attempts-list', $resolver->resolve(LoginAttemptsList::class));
        Livewire::component('synauth-backend.blocked-logins-list', $resolver->resolve(BlockedLoginsList::class));
        Livewire::component('synauth-backend.api-user-list', $resolver->resolve(ApiUserList::class));
        Livewire::component('synauth-backend.api-user-form', $resolver->resolve(ApiUserForm::class));

        // OTP Protection components
        Livewire::component('synauth-otp-challenge', $resolver->resolve(OtpChallenge::class));
        Livewire::component('synauth-otp-verify-action', $resolver->resolve(OtpVerifyAction::class));
        Livewire::component('synauth-activity-metadata-viewer', $resolver->resolve(ActivityMetadataViewer::class));

        // Profile management components
        Livewire::component('synauth-profile.edit-profile', $resolver->resolve(EditProfile::class));
        Livewire::component('synauth-profile.security', $resolver->resolve(Security::class));
        Livewire::component('synauth-profile.passkeys', $resolver->resolve(Passkeys::class));
        Livewire::component('synauth-profile.activity-log', $resolver->resolve(ActivityLog::class));

        // Settings
        Livewire::component('synauth-backend.settings', $resolver->resolve(Settings::class));
    }

    protected function registerLaravelComponents(): void
    {
        // Use app('blade.compiler') directly instead of Blade facade to avoid
        // stale facade instance issue in Livewire v4 where the facade root
        // and the container-resolved BladeCompiler are different instances.
        app('blade.compiler')->component(RecaptchaWidget::class, 'synauth-recaptcha-widget');
        app('blade.compiler')->component(Country::class, 'synauth-country');
    }

    /**
     * Register custom middleware.
     */
    protected function registerMiddleware(): void
    {
        $router = $this->app->make(Router::class);

        // Register web authentication middleware
        $router->aliasMiddleware('synauth:auth', Authenticate::class);

        // Override Laravel's default auth middleware if configured
        if (config('synapps.auth.override_default_auth', false)) {
            $router->aliasMiddleware('auth', Authenticate::class);
        }
        $router->aliasMiddleware('can-access', Permission::class);
        $router->aliasMiddleware('has-role', HasRole::class);
        $router->aliasMiddleware('backend-access', BackendAccess::class);
        $router->aliasMiddleware('otp-protect', OtpProtect::class);
        $router->aliasMiddleware('2fa-refresh', Refresh2FA::class);

        // Register API middleware
        $router->aliasMiddleware('api.auth', Http\Middleware\Api\Authenticate::class);
        $router->aliasMiddleware('api.permission', CheckPermission::class);
        $router->aliasMiddleware('api.role', CheckRole::class);
        $router->aliasMiddleware('api.token.expiry', CheckTokenExpiry::class);
        $router->aliasMiddleware('api.signed', Http\Middleware\Api\VerifyRequestSignature::class);
        $router->aliasMiddleware('api.client.token', ValidateClientToken::class);

        // Force users with a temporary password to change it (web only; API handled in ApiAuthService)
        $router->pushMiddlewareToGroup('web', RequirePasswordChange::class);
        // Keep an impersonating dev out of the impersonated user's account settings
        $router->pushMiddlewareToGroup('web', BlockWhileImpersonating::class);
        Livewire::addPersistentMiddleware([RequirePasswordChange::class, BlockWhileImpersonating::class]);
    }

    protected function registerRoutes(): void
    {
        $modulePaths = config('synapse.module_path.general', []);

        $backendPrefix = config('synapps.auth.routes.backend_prefix', '/apps');
        $backendNamePrefix = config('synapps.auth.routes.backend_name_prefix', 'backend');

        if (strpos($backendPrefix, '/') !== 0) {
            $backendPrefix = '/'.$backendPrefix;
        }

        foreach ($modulePaths as $id => $path) {
            $modulePrefix = config(
                'synapps.modules.'.$id.'.url_prefix',
                ($id == 'home' ? '' : Str::slug($id, '-'))
            );
            $routesPath = rtrim($path, DS).DS.'routes'.DS;
            if (file_exists($routesPath.DS.'web.backend.php')) {
                Route::middleware(['web', 'auth', '2fa-refresh', 'backend-access'])
                    ->name($backendNamePrefix.'.'.$id.'.')
                    ->prefix($backendPrefix.'/'.$modulePrefix)
                    ->group($routesPath.'web.backend.php');

            }
        }

        // API routes are handled automatically by Synapse
        // No manual registration needed
    }

    /**
     * Register custom Blade directives for authorization.
     */
    protected function registerBladeDirectives(): void
    {
        $blade = app('blade.compiler');

        // @canAccess('module.feature', 'action')
        $blade->if('canAccess', function ($permission) {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->can($permission);
        });

        // @hasRole('role')
        $blade->if('hasRole', function ($role) {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->hasRole($role);
        });

        // @isDev - Check if user is dev/superuser
        $blade->if('isDev', function () {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->isDev();
        });

        // @impersonating - Current session is a dev acting as another user
        $blade->if('impersonating', function () {
            return app(ImpersonationService::class)->isImpersonating();
        });

        // @isActive - Check if user is active
        $blade->if('isActive', function () {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->isActive();
        });

        // @isBanned - Check if user is banned
        $blade->if('isBanned', function () {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->isBanned();
        });

        // @isBlocked - Check if user is temporarily blocked
        $blade->if('isBlocked', function () {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->isBlocked();
        });

        // @emailVerified - Check if user's email is verified
        $blade->if('emailVerified', function () {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->hasVerifiedEmail();
        });

        // @has2FA - Check if user has 2FA enabled
        $blade->if('has2FA', function () {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->two_factor_enabled;
        });

        // @hasAnyRole('admin|editor') - true if the user has any of the pipe-separated roles
        $blade->if('hasAnyRole', function ($roles) {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->hasAnyRole($roles);
        });

        // @hasDirectPermission('module.feature.action') - granted by a direct user-level
        // allow grant specifically, not by a role (see PermissionResolver/PermissionResult)
        $blade->if('hasDirectPermission', function ($permission) {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->resolvePermission($permission)->source === 'direct_allow';
        });

        // @isDenied('module.feature.action') - explicitly blocked by a direct deny rule,
        // as opposed to simply not being granted
        $blade->if('isDenied', function ($permission) {
            if (! Auth::check()) {
                return false;
            }

            /** @var User $user */
            $user = Auth::user();

            return $user->resolvePermission($permission)->source === 'direct_deny';
        });

        // PascalCase end aliases — Blade::if() registers closing tags as 'end'+name (all lowercase),
        // so @endcanAccess would work but @endCanAccess would not without these explicit aliases.
        $blade->directive('endCanAccess', fn () => '<?php endif; ?>');
        $blade->directive('endHasRole', fn () => '<?php endif; ?>');
        $blade->directive('endIsDev', fn () => '<?php endif; ?>');
        $blade->directive('endIsActive', fn () => '<?php endif; ?>');
        $blade->directive('endIsBanned', fn () => '<?php endif; ?>');
        $blade->directive('endIsBlocked', fn () => '<?php endif; ?>');
        $blade->directive('endEmailVerified', fn () => '<?php endif; ?>');
        $blade->directive('endHas2FA', fn () => '<?php endif; ?>');
        $blade->directive('endHasAnyRole', fn () => '<?php endif; ?>');
        $blade->directive('endHasDirectPermission', fn () => '<?php endif; ?>');
        $blade->directive('endIsDenied', fn () => '<?php endif; ?>');

        // PascalCase @unless<Name> aliases — Blade::if() auto-registers a lowercase
        // 'unless'+name form (e.g. @unlesscanAccess), matching the same gap the
        // PascalCase @end<Name> aliases above solve for closing tags. Each alias
        // reuses the existing @end<Name> closer above — Blade::if()'s own
        // auto-generated unless<name> also closes with end<name>, never a separate
        // endunless<name>, so no new closing tags are needed here.
        $blade->directive('unlessCanAccess', fn ($expression) => "<?php if (! app('blade.compiler')->check('canAccess', {$expression})): ?>");
        $blade->directive('unlessHasRole', fn ($expression) => "<?php if (! app('blade.compiler')->check('hasRole', {$expression})): ?>");
        $blade->directive('unlessHasAnyRole', fn ($expression) => "<?php if (! app('blade.compiler')->check('hasAnyRole', {$expression})): ?>");
        $blade->directive('unlessIsDev', fn () => "<?php if (! app('blade.compiler')->check('isDev')): ?>");
        $blade->directive('unlessIsActive', fn () => "<?php if (! app('blade.compiler')->check('isActive')): ?>");
        $blade->directive('unlessIsBanned', fn () => "<?php if (! app('blade.compiler')->check('isBanned')): ?>");
        $blade->directive('unlessIsBlocked', fn () => "<?php if (! app('blade.compiler')->check('isBlocked')): ?>");
        $blade->directive('unlessEmailVerified', fn () => "<?php if (! app('blade.compiler')->check('emailVerified')): ?>");
        $blade->directive('unlessHas2FA', fn () => "<?php if (! app('blade.compiler')->check('has2FA')): ?>");
        $blade->directive('unlessHasDirectPermission', fn ($expression) => "<?php if (! app('blade.compiler')->check('hasDirectPermission', {$expression})): ?>");
        $blade->directive('unlessIsDenied', fn ($expression) => "<?php if (! app('blade.compiler')->check('isDenied', {$expression})): ?>");
    }

    /**
     * Configure guest middleware redirect.
     */
    protected function configureGuestRedirect(): void
    {
        RedirectIfAuthenticated::redirectUsing(function () {
            return backend_route(config('synapps.auth.routes.after_login'));
        });
    }

    /**
     * Configure rate limiting for API endpoints.
     */
    protected function configureRateLimiting(): void
    {
        // API Login rate limiting
        RateLimiter::for('api-login', function (Request $request) {
            $loginAttempts = config('synapps.auth.api.rate_limiting.login_attempts', 5);
            $decayMinutes = config('synapps.auth.api.rate_limiting.login_decay_minutes', 1);

            return Limit::perMinutes($decayMinutes, $loginAttempts)
                ->by($request->input('credential').'|'.$request->ip())
                ->response(fn () => response()->json([
                    'success' => false,
                    'message' => 'Too many login attempts. Please try again later.',
                    'error' => 'rate_limit_exceeded',
                ], 429)->withHeaders([
                    'X-RateLimit-Limit' => $loginAttempts,
                    'X-RateLimit-Remaining' => 0,
                    'Retry-After' => $decayMinutes * 60,
                    'X-RateLimit-Reset' => now()->addMinutes($decayMinutes)->timestamp,
                ]));
        });

        // General API requests rate limiting
        RateLimiter::for('api', function (Request $request) {
            $apiRequests = config('synapps.auth.api.rate_limiting.api_requests', 60);
            $decayMinutes = config('synapps.auth.api.rate_limiting.api_decay_minutes', 1);

            return Limit::perMinutes($decayMinutes, $apiRequests)
                ->by($request->user()?->id ?: $request->ip())
                ->response(fn () => response()->json([
                    'success' => false,
                    'message' => 'Too many requests. Please slow down.',
                    'error' => 'rate_limit_exceeded',
                ], 429)->withHeaders([
                    'X-RateLimit-Limit' => $apiRequests,
                    'X-RateLimit-Remaining' => 0,
                    'Retry-After' => $decayMinutes * 60,
                    'X-RateLimit-Reset' => now()->addMinutes($decayMinutes)->timestamp,
                ]));
        });
    }
}
