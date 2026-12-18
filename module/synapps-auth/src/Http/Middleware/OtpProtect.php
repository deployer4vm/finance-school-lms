<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Services\OtpProtectionService;

class OtpProtect
{
    public function __construct(
        protected OtpProtectionService $service
    ) {}

    /**
     * Handle an incoming request.
     *
     * Middleware signature: otp-protect:{rememberMinutes?},{layout?}
     *
     * Examples:
     *   otp-protect          → default remember + default layout
     *   otp-protect:0        → ask every time, default layout
     *   otp-protect:30       → remember 30 min, default layout
     *   otp-protect:15,app   → remember 15 min, app layout
     *   otp-protect:0,guest  → every time, guest layout
     */
    public function handle(Request $request, Closure $next, ?string $rememberMinutes = null, ?string $layout = null): Response
    {
        // If not authenticated, pass through (let auth middleware handle)
        if (! Auth::check()) {
            return $next($request);
        }

        // Parse remember minutes
        $minutes = $rememberMinutes !== null
            ? (int) $rememberMinutes
            : $this->service->getDefaultRememberMinutes();

        // Check if already verified within the remember window
        if ($minutes > 0 && $this->service->isRouteVerified($request, $minutes)) {
            return $next($request);
        }

        // Resolve layout
        $resolvedLayout = $layout ?? $this->service->getDefaultChallengeLayout();

        // Store context in session for the OTP challenge page
        session([
            'otp_protect.intended_url' => $request->fullUrl(),
            'otp_protect.remember_minutes' => $minutes,
            'otp_protect.layout' => $resolvedLayout,
            'otp_protect.back_url' => $request->headers->get('referer'),
        ]);

        // Handle Livewire/AJAX requests differently
        if ($request->header('X-Livewire') || $request->expectsJson()) {
            return response()->json([
                'message' => __('synauth::otp_protect.verification_required'),
                'redirect' => route('auth.otp-challenge'),
            ], 403);
        }

        return redirect()->route('auth.otp-challenge');
    }
}
