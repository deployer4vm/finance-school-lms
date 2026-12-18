<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;

class ValidateClientToken
{
    /**
     * The header name callers must supply.
     */
    public const HEADER_NAME = 'X-App-Token';

    /**
     * Handle an incoming request.
     *
     * Validates that the request carries a valid client token and that the
     * originating IP is allowed by the owning API User's permanent token.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $headerValue = $request->header(self::HEADER_NAME);

        if (! $headerValue) {
            return response()->json([
                'success' => false,
                'message' => __('synauth::api_users.messages.client_token_required'),
                'error' => 'client_token_required',
            ], 401);
        }

        // Sanctum stores hash('sha256', $tokenPart) where $tokenPart is the
        // value after the `|` separator in the full `{id}|{token}` string.
        // Strip the ID prefix so the hash matches what is stored in the DB.
        $tokenPart = str_contains($headerValue, '|')
            ? substr($headerValue, strpos($headerValue, '|') + 1)
            : $headerValue;

        $hashedToken = hash('sha256', $tokenPart);

        /** @var ApiToken|null $clientToken */
        $clientToken = ApiToken::where('token', $hashedToken)
            ->where('type', ApiToken::TYPE_CLIENT)
            ->with('tokenable')
            ->first();

        if (! $clientToken) {
            return response()->json([
                'success' => false,
                'message' => __('synauth::api_users.messages.invalid_client_token'),
                'error' => 'invalid_client_token',
            ], 401);
        }

        // Validate IP against owning API User's permanent token(s).
        // IP check is skipped when the API User has no permanent tokens
        // (fail-open — consistent with unconfigured allowed_ips elsewhere).
        $apiUser = $clientToken->tokenable;

        if (! $apiUser instanceof User) {
            return response()->json([
                'success' => false,
                'message' => __('synauth::api_users.messages.invalid_client_token'),
                'error' => 'invalid_client_token',
            ], 401);
        }

        $permanentTokens = $apiUser->apiTokens()
            ->where('type', ApiToken::TYPE_PERMANENT)
            ->get();

        if ($permanentTokens->isNotEmpty()) {
            $ipAllowed = false;

            foreach ($permanentTokens as $token) {
                if ($token->isIpAllowed($request->ip())) {
                    $ipAllowed = true;
                    break;
                }
            }

            if (! $ipAllowed) {
                return response()->json([
                    'success' => false,
                    'message' => __('synauth::api_users.messages.ip_not_allowed'),
                    'error' => 'ip_not_allowed',
                ], 403);
            }
        }

        $clientToken->touchLastUsed();

        return $next($request);
    }
}
