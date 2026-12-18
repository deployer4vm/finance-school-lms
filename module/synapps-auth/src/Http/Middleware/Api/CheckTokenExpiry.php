<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Models\ApiToken;

class CheckTokenExpiry
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('sanctum')->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'error' => 'unauthenticated',
            ], 401);
        }

        // Get the current access token
        $token = $user->currentAccessToken();

        if ($token instanceof ApiToken) {
            // Check if token is expired
            if ($token->isExpired()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your access token has expired. Please refresh your token.',
                    'error' => 'token_expired',
                ], 401);
            }

            // Check IP whitelist
            if (! $token->isIpAllowed($request->ip())) {
                return response()->json([
                    'success' => false,
                    'message' => __('synauth::api_users.messages.ip_not_allowed'),
                    'error' => 'ip_not_allowed',
                ], 403);
            }

            // Update last_used_at timestamp
            $token->touchLastUsed();
        }

        return $next($request);
    }
}
