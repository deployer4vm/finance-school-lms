<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynAuth\Models\User;

class Refresh2FA
{
    private const SCOPE_DEV = 'dev';

    private const SCOPE_USERS = 'users';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        if (! (bool) config('synapps.auth.two_factor.session_refresh.enabled', false)) {
            return $next($request);
        }

        /** @var User $user */
        $user = Auth::user();
        $scope = $user->isDev() ? self::SCOPE_DEV : self::SCOPE_USERS;

        if (! (bool) config("synapps.auth.two_factor.session_refresh.{$scope}.enabled", false)) {
            return $next($request);
        }

        if ($request->session()->get('2fa_session_validated') === true) {
            return $next($request);
        }

        if (! $request->session()->has('2fa_session_initialized')) {
            $request->session()->put([
                '2fa_session_initialized' => true,
                'session_via_remember' => Auth::viaRemember(),
            ]);
        }

        if ($request->session()->get('session_via_remember') !== true) {
            $request->session()->put('2fa_session_validated', true);

            return $next($request);
        }

        $intervalHours = (int) config("synapps.auth.two_factor.session_refresh.{$scope}.interval_hours", 24);

        if (
            $intervalHours > 0
            && $user->last_2fa_at !== null
            && now()->diffInHours($user->last_2fa_at, absolute: true) < $intervalHours
        ) {
            $request->session()->put('2fa_session_validated', true);

            return $next($request);
        }

        $layout = (string) config('synapps.auth.two_factor.session_refresh.challenge_layout', 'app');

        $request->session()->put([
            'otp_protect.intended_url' => $request->fullUrl(),
            'otp_protect.session_refresh' => true,
            'otp_protect.layout' => $layout,
            'otp_protect.back_url' => $request->headers->get('referer'),
        ]);

        if ($request->header('X-Livewire') || $request->expectsJson()) {
            return response()->json([
                'message' => __('synauth::otp_protect.verification_required'),
                'redirect' => route('auth.otp-challenge'),
            ], 403);
        }

        return redirect()->route('auth.otp-challenge');
    }
}
