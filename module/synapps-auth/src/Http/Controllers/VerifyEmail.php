<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use VmEngine\SynAuth\Services\AuthService;

class VerifyEmail
{
    public function __invoke(Request $request, AuthService $authService, int $id, string $hash): RedirectResponse
    {
        $result = $authService->verifyEmail((int) $id, $hash);

        if ($result['success']) {
            session()->flash('success', $result['message']);

            return redirect(backend_route(config('synapps.auth.routes.after_login')));
        }

        session()->flash('error', $result['message']);

        return redirect()->route('auth.verification.notice');
    }
}
