<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Models\User;

class Authenticate
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is authenticated via Sanctum
        $user = Auth::guard('sanctum')->user();

        if (! $user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'error' => 'unauthenticated',
            ], 401);
        }

        // Check if user is banned
        if ($user->isBanned()) {
            $message = 'Your account has been banned.';
            if ($user->status_reason) {
                $message .= ' Reason: '.$user->status_reason;
            }

            return response()->json([
                'success' => false,
                'message' => $message,
                'error' => 'account_banned',
            ], 403);
        }

        // Check if user is blocked
        if ($user->isBlocked()) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is temporarily blocked. Please try again later.',
                'error' => 'account_blocked',
                'blocked_until' => $user->blocked_until,
            ], 403);
        }

        // Check if user is active
        if (! $user->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is inactive. Please contact support.',
                'error' => 'account_inactive',
            ], 403);
        }

        return $next($request);
    }
}
