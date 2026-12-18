<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  string  $permission  Permission string (e.g., "auth.users.read") or pipe-separated permissions (e.g., "auth.users.read|auth.users.update")
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::guard('sanctum')->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'error' => 'unauthenticated',
            ], 401);
        }

        // Split permissions by pipe (OR logic)
        $permissions = explode('|', $permission);

        // Check if user has any of the permissions
        foreach ($permissions as $perm) {
            if ($user->can(trim($perm))) {
                return $next($request);
            }
        }

        // Permission denied
        return response()->json([
            'success' => false,
            'message' => 'You do not have permission to perform this action.',
            'error' => 'permission_denied',
            'required_permission' => $permission,
        ], 403);
    }
}
