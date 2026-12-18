<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\User;

/**
 * Lets a dev act as a non-dev user on the web. State is a single session key;
 * AuthService::logActivity() reads it so every log row written meanwhile
 * carries the dev's id in impersonator_id.
 */
class ImpersonationService
{
    /**
     * Session key holding the real (dev) user's id while impersonating.
     */
    public const SESSION_KEY = 'impersonator_id';

    public function isImpersonating(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    public function impersonator(): ?User
    {
        $impersonatorId = session(self::SESSION_KEY);

        return is_int($impersonatorId) ? User::find($impersonatorId) : null;
    }

    public function canImpersonate(User $actor, User $target): bool
    {
        return $actor->isDev()
            && ! $target->isDev()
            && $actor->id !== $target->id
            && ! $this->isImpersonating();
    }

    /**
     * Switch the session to $target, remembering $actor as the impersonator.
     *
     * @throws AuthorizationException
     */
    public function start(User $actor, User $target): void
    {
        if (! $this->canImpersonate($actor, $target)) {
            throw new AuthorizationException(__('synauth::impersonation.messages.not_allowed'));
        }

        // Logged before the session key is set, so the row belongs to the dev alone.
        SynAuth::logActivity(
            $actor->id,
            'impersonate.start',
            "{$actor->name} started impersonating {$target->name}",
            'impersonation',
            'auth',
            null,
            $this->targetSnapshot($target),
        );

        Auth::login($target);
        session()->put(self::SESSION_KEY, $actor->id);
    }

    /**
     * Return the session to the impersonating dev.
     *
     * @throws AuthorizationException when not impersonating
     */
    public function stop(): User
    {
        $impersonator = $this->impersonator();

        if ($impersonator === null) {
            throw new AuthorizationException(__('synauth::impersonation.messages.not_impersonating'));
        }

        $target = Auth::user();

        session()->forget(self::SESSION_KEY);
        Auth::login($impersonator);

        SynAuth::logActivity(
            $impersonator->id,
            'impersonate.stop',
            "{$impersonator->name} stopped impersonating ".($target instanceof User ? $target->name : 'unknown user'),
            'impersonation',
            'auth',
            null,
            $target instanceof User ? $this->targetSnapshot($target) : null,
        );

        return $impersonator;
    }

    /**
     * @return array{id: int, name: string, email: string}
     */
    private function targetSnapshot(User $target): array
    {
        return ['id' => $target->id, 'name' => $target->name, 'email' => $target->email];
    }
}
