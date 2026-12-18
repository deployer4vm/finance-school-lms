<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use VmEngine\SynAuth\Services\AuthService;

class LogoutController extends Controller
{
    /**
     * Log the user out of the application.
     */
    public function __invoke(AuthService $authService): RedirectResponse
    {
        $authService->logout();

        session()->flash('success', 'You have been logged out successfully.');

        return redirect()->route(config('synapps.auth.routes.after_logout', 'auth.login'));
    }
}
