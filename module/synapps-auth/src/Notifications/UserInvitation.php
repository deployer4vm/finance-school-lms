<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use VmEngine\SynAuth\Models\User;

/**
 * Invitation email: a link to choose a password for an account an admin created.
 */
class UserInvitation extends Notification
{
    public function __construct(
        public string $acceptUrl,
        public ?string $inviterName,
        public int $expiryHours,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $brand = (string) config('synapps.apps.app_name', config('app.name'));

        return (new MailMessage)
            ->subject(__('synauth::invitations.mail.subject', ['app' => $brand]))
            ->greeting(__('synauth::invitations.mail.greeting', ['name' => $notifiable->name]))
            ->line($this->inviterName !== null
                ? __('synauth::invitations.mail.intro', ['inviter' => $this->inviterName, 'app' => $brand])
                : __('synauth::invitations.mail.intro_no_inviter', ['app' => $brand]))
            ->action(__('synauth::invitations.mail.action'), $this->acceptUrl)
            ->line(__('synauth::invitations.mail.expiry', ['hours' => $this->expiryHours]))
            ->line(__('synauth::invitations.mail.outro'));
    }
}
