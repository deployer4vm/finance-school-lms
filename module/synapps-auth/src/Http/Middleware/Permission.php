<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Models\User;

class Permission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $acl): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return response()
                ->redirectToRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), ['msg' => 'unknown_user'])
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        $permissions = explode('|', $acl);

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        return response()
            ->redirectToRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true))
            ->with('error', __('auth::users.messages.permission_denied'));
    }
}
