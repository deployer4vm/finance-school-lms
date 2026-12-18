<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class VerifyEmail extends BaseVerifyEmail
{
    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject(__('synauth::auth.email.verify_subject'))
            ->greeting(__('synauth::auth.email.verify_greeting', ['name' => $notifiable->name]))
            ->line(__('synauth::auth.email.verify_line1'))
            ->action(__('synauth::auth.email.verify_action'), $verificationUrl)
            ->line(__('synauth::auth.email.verify_line2', ['minutes' => config('auth.verification.expire', 60)]))
            ->line(__('synauth::auth.email.verify_line3'));
    }

    /**
     * Get the verification URL for the given notifiable.
     */
    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute(
            'auth.verification.verify',
            now()->addMinutes(config('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
}
