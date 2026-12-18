<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware\Api;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyRequestSignature
{
    /**
     * ISO 8601 timestamp pattern (e.g. 2026-04-17T10:15:30+00:00 or 2026-04-17T10:15:30.123Z).
     * Rejects permissive formats that Carbon::parse would otherwise accept
     * (RFC 2822, human strings, pure integers, etc.).
     */
    private const ISO8601_PATTERN = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:?\d{2})$/';

    /**
     * Verify the HMAC-SHA256 signature on the incoming request.
     *
     * Usage:
     *   api.signed          → default 300s tolerance (from config)
     *   api.signed:60       → override tolerance to 60 seconds
     *
     * StringToSign format: METHOD\nPATH\nTIMESTAMP\nSHA256(BODY)
     * PATH excludes the query string; consumers that need query-param integrity
     * should include the relevant values in the request body or use a signed URL scheme.
     */
    public function handle(Request $request, Closure $next, ?string $tolerance = null): Response
    {
        $toleranceSeconds = $tolerance !== null
            ? max(1, (int) $tolerance)
            : max(1, (int) config('synapps.auth.api.signing.tolerance_seconds', 300));

        $timestamp = $request->header('X-Timestamp');
        $signature = $request->header('X-Signature');

        if (! $timestamp || ! $signature) {
            return response()->json([
                'success' => false,
                'message' => 'Missing required signature headers (X-Timestamp, X-Signature).',
                'error' => 'missing_signature_headers',
            ], 401);
        }

        if (! preg_match(self::ISO8601_PATTERN, $timestamp)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid X-Timestamp format. Use ISO 8601.',
                'error' => 'invalid_timestamp',
            ], 400);
        }

        try {
            $requestTime = Carbon::parse($timestamp);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid X-Timestamp format. Use ISO 8601.',
                'error' => 'invalid_timestamp',
            ], 400);
        }

        if (abs(now()->diffInSeconds($requestTime)) > $toleranceSeconds) {
            return response()->json([
                'success' => false,
                'message' => 'Request timestamp is too old or too far in the future.',
                'error' => 'timestamp_expired',
            ], 401);
        }

        $token = $request->user()?->currentAccessToken();

        if (! $token || empty($token->signing_secret)) {
            return response()->json([
                'success' => false,
                'message' => 'API token does not have a signing secret configured.',
                'error' => 'signing_not_configured',
            ], 403);
        }

        $method = strtoupper($request->method());
        $path = '/'.ltrim($request->path(), '/');
        $bodyHash = hash('sha256', (string) $request->getContent());

        $stringToSign = implode("\n", [$method, $path, $timestamp, $bodyHash]);
        $expectedSignature = base64_encode(
            hash_hmac('sha256', $stringToSign, $token->signing_secret, true)
        );

        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid request signature.',
                'error' => 'invalid_signature',
            ], 401);
        }

        return $next($request);
    }
}
