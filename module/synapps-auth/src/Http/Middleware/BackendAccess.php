<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;

class BackendAccess
{
    /**
     * Block access to backend routes if the authenticated user's roles
     * do not grant backend access. Dev users always bypass this check.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('auth.login');
        }

        if ($user->isDev()) {
            return $next($request);
        }

        if (! $user->canAccessBackend()) {
            return redirect()
                ->route(config('synapps.auth.routes.after_login_frontend', 'auth.login'))
                ->with('error', __('synauth::auth.backend_access_denied'));
        }

        return $next($request);
    }
}
