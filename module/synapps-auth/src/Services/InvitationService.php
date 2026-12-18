<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Hash;
use Throwable;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\UserInvitation;

/**
 * Email invitations: an admin-created user chooses their own password from a link.
 *
 * The link's stamp is an HMAC (keyed with APP_KEY) of the user id, email and users.invited_at,
 * so it cannot be forged, a resend (new invited_at) or an email change kills older links, and
 * accepting (invited_at cleared) kills it too. Expiry is invited_at + invitations.expiry_hours, checked server-side.
 */
class InvitationService
{
    public const string STATE_VALID = 'valid';

    public const string STATE_EXPIRED = 'expired';

    /** Unknown user, no pending invitation, or a forged / replaced / used link. */
    public const string STATE_INVALID = 'invalid';

    public function __construct(private AuthService $authService) {}

    public function isEnabled(): bool
    {
        return (bool) config('synapps.auth.features.invitations', false);
    }

    public function expiryHours(): int
    {
        return max(1, (int) config('synapps.auth.invitations.expiry_hours', 48));
    }

    /**
     * Start or restart the user's invitation and email the link.
     * Returns false when the email could not be sent; the invitation stays pending so it can be resent.
     */
    public function invite(User $user, ?User $actor): bool
    {
        $isResend = $user->invited_at !== null;

        $user->forceFill(['invited_at' => now()])->save();

        $this->authService->logActivity(
            $actor?->id,
            $isResend ? 'invitation.resent' : 'user.invited',
            ($isResend ? 'Resent the invitation to ' : 'Invited ').$user->email,
            'auth.users',
            after: ['id' => $user->id, 'email' => $user->email],
        );

        try {
            $user->notify(new UserInvitation($this->acceptUrl($user), $actor?->name, $this->expiryHours()));
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    public function acceptUrl(User $user): string
    {
        return route('auth.invitation.accept', ['user' => $user->id, 'stamp' => $this->stamp($user)]);
    }

    /**
     * When the pending invitation's link expires; null when no invitation is pending.
     */
    public function expiresAt(User $user): ?CarbonInterface
    {
        return $user->invited_at?->copy()->addHours($this->expiryHours());
    }

    /**
     * One of the STATE_* constants for a link's user and stamp.
     */
    public function linkState(?User $user, string $stamp): string
    {
        $invitedAt = $user?->invited_at;

        if ($user === null || $invitedAt === null || ! hash_equals($this->stamp($user), $stamp)) {
            return self::STATE_INVALID;
        }

        return $invitedAt->copy()->addHours($this->expiryHours())->isPast() ? self::STATE_EXPIRED : self::STATE_VALID;
    }

    /**
     * Set the invited user's password and end the invitation. The link came from their inbox,
     * so the email counts as verified.
     */
    public function accept(User $user, string $password): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            'password_change_required' => false,
            'invited_at' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->authService->logActivity($user->id, 'invitation.accepted', 'Accepted the invitation and set a password', 'auth.users');
    }

    /**
     * HMAC of the user id, email and invitation time (seconds), keyed with APP_KEY. The email is
     * in it so a link sent to a mistyped address dies when an admin corrects the address.
     */
    public function stamp(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->email.'|'.$user->invited_at?->getTimestamp(), (string) config('app.key'));
    }
}
