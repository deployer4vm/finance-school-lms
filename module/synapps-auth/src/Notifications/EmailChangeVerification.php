<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class EmailChangeVerification extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        private int $userId,
        private string $userName,
        private string $newEmail,
        private string $token
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl();

        return (new MailMessage)
            ->subject(__('synauth::profile.email_change.verify_subject'))
            ->greeting(__('synauth::profile.email_change.verify_greeting', ['name' => $this->userName]))
            ->line(__('synauth::profile.email_change.verify_line1', ['email' => $this->newEmail]))
            ->line(__('synauth::profile.email_change.verify_line2'))
            ->action(__('synauth::profile.email_change.verify_action'), $verificationUrl)
            ->line(__('synauth::profile.email_change.verify_line3', ['hours' => 24]))
            ->line(__('synauth::profile.email_change.verify_line4'));
    }

    /**
     * Get the verification URL.
     */
    protected function verificationUrl(): string
    {
        return URL::temporarySignedRoute(
            'auth.profile.email.verify',
            now()->addHours(24),
            [
                'id' => $this->userId,
                'token' => $this->token,
            ]
        );
    }
}
