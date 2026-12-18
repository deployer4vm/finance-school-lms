<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Models\User;

class HasRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return response()
                ->redirectToRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true))
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        $rolesArray = explode('|', $roles);

        $user->loadMissing('roles');

        foreach ($rolesArray as $role) {
            if ($user->roles->contains('slug', $role)) {
                return $next($request);
            }
        }

        return response()
            ->redirectToRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true))
            ->with('error', __('auth::users.messages.permission_denied'));
    }
}
