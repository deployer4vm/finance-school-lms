<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SynApps\Modules\Academy\Models\InstitutionInvitation;

class InstitutionInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $invitationId, private string $institutionName)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return InstitutionInvitation::where('public_id', $this->invitationId)->pending()->exists();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Institution invitation · Finance School')
            ->line('You have been invited to join '.$this->institutionName.' on Finance School.')
            ->line('Sign in or create an account using the email address that received this invitation. Verify that address before accepting.')
            ->action('View invitation', route('academy.institutions.invitation.show', $this->invitationId))
            ->line('The invitation is valid for '.InstitutionInvitation::VALID_DAYS.' days.');
    }
}
