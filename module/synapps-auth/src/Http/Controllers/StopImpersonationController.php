<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\ImpersonationService;

class StopImpersonationController extends Controller
{
    /**
     * End impersonation and return the dev to the users list.
     */
    public function __invoke(ImpersonationService $impersonation, AuthService $authService): RedirectResponse
    {
        if (! $impersonation->isImpersonating()) {
            return redirect('/');
        }

        // The dev account vanished mid-impersonation: end the session rather than leave it as the user.
        // The key is dropped first so the logout log row doesn't reference the missing user.
        if ($impersonation->impersonator() === null) {
            session()->forget(ImpersonationService::SESSION_KEY);
            $authService->logout();

            return redirect()->route(config('synapps.auth.routes.after_logout', 'auth.login'));
        }

        $impersonation->stop();

        return redirect()->to(backend_route('auth.users.index'));
    }
}
