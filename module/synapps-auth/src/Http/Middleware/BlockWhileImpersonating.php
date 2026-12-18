<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Services\ImpersonationService;

/**
 * Keeps an impersonating dev out of the impersonated user's account settings
 * (profile, email, 2FA, API tokens, password), so impersonation can't be used
 * to take over the account. Appended to the `web` group and registered as
 * Livewire persistent middleware, like RequirePasswordChange.
 */
class BlockWhileImpersonating
{
    /**
     * @var list<string>
     */
    private const BLOCKED_ROUTES = [
        'auth.profile.*',
        'auth.settings.two-factor',
        'auth.password.change',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()
            && $request->session()->has(ImpersonationService::SESSION_KEY)
            && $request->routeIs(...self::BLOCKED_ROUTES)) {
            abort(403, __('synauth::impersonation.messages.blocked'));
        }

        return $next($request);
    }
}
