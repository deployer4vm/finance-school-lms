<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  string  $role  Role slug (e.g., "admin") or pipe-separated roles (e.g., "admin|editor")
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = Auth::guard('sanctum')->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'error' => 'unauthenticated',
            ], 401);
        }

        // Split roles by pipe (OR logic)
        $roles = explode('|', $role);

        // Check if user has any of the roles
        foreach ($roles as $roleSlug) {
            if ($user->hasRole(trim($roleSlug))) {
                return $next($request);
            }
        }

        // Role not found
        return response()->json([
            'success' => false,
            'message' => 'You do not have the required role to access this resource.',
            'error' => 'role_required',
            'required_role' => $role,
        ], 403);
    }
}
