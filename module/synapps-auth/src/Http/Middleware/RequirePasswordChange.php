<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\ImpersonationService;

/**
 * Sends users who must change their password (temporary or expired) to the
 * change-password page until they set a new one. Appended to the `web` group
 * and registered as Livewire persistent middleware, so `/livewire/update`
 * calls are re-checked against the page they originated from.
 */
class RequirePasswordChange
{
    /**
     * Routes a flagged user may still reach. `*livewire.*` lets the Livewire
     * endpoints through here; persistent middleware re-runs this check against
     * the component's originating route instead.
     *
     * @var list<string>
     */
    private const ALLOWED_ROUTES = [
        'auth.password.change',
        'auth.logout.frontend',
        '*auth.logout',
        '*livewire.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User
            && $user->mustChangePassword()
            && ! $this->isImpersonating($request)
            && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            return redirect()->route('auth.password.change');
        }

        return $next($request);
    }

    /**
     * An impersonating dev must never set the user's password, and
     * auth.password.change is blocked for them, so skip the redirect.
     */
    private function isImpersonating(Request $request): bool
    {
        return $request->hasSession()
            && $request->session()->has(ImpersonationService::SESSION_KEY);
    }
}
