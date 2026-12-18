<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use VmEngine\SynAuth\Models\User;

class ResetPassword extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $token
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
     *
     * @param  User  $notifiable
     */
    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = $this->resetUrl($notifiable);

        return (new MailMessage)
            ->subject(__('synauth::auth.email.reset_subject'))
            ->greeting(__('synauth::auth.email.reset_greeting', ['name' => $notifiable->name]))
            ->line(__('synauth::auth.email.reset_line1'))
            ->action(__('synauth::auth.email.reset_action'), $resetUrl)
            ->line(__('synauth::auth.email.reset_line2', ['minutes' => config('auth.passwords.users.expire', 60)]))
            ->line(__('synauth::auth.email.reset_line3'));
    }

    /**
     * Get the reset password URL for the given notifiable.
     *
     * @param  User  $notifiable
     */
    protected function resetUrl(object $notifiable): string
    {
        return url(route('auth.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}
