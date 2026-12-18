<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\UserService;

class ProfileEmailVerification
{
    public function __invoke(Request $request, UserService $userService, int $id, string $token): RedirectResponse
    {
        /** @var User|null $user */
        $user = User::find($id);

        // Verify user exists and is the authenticated user
        if (! $user || $user->id !== Auth::id()) {
            session()->flash('error', __('synauth::profile.email_change.verification_failed'));

            return redirect()->route('auth.profile.edit');
        }

        // Verify email change
        $result = $userService->verifyEmailChange($user, $token);

        if ($result) {
            // Log out user after email change
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            session()->flash('success', __('synauth::profile.email_change.verified'));

            return redirect()->route('auth.login');
        }

        session()->flash('error', __('synauth::profile.email_change.invalid_token'));

        return redirect()->route('auth.profile.edit');
    }
}
