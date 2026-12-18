<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use VmEngine\SynAuth\Models\User;

class SendOtpCode extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $code,
        public int $expiryMinutes,
        public bool $forLogin = true,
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
    public function toMail(User $notifiable): MailMessage
    {
        $brand = config('synapps.apps.app_name', config('app.name'));

        return (new MailMessage)
            ->subject($this->forLogin ? __('Two-Factor Authentication Code') : __('Verification Code'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->forLogin
                ? __('You have requested to log in to your account.')
                : __('A verification code was requested to confirm an action on your account.'))
            ->line(__('Your verification code is:'))
            ->line('**'.$this->code.'**')
            ->line(__('This code will expire in :minutes minutes.', ['minutes' => $this->expiryMinutes]))
            ->line($this->forLogin
                ? __('If you did not attempt to log in, please ignore this email and ensure your account is secure.')
                : __('If you did not request this code, please ignore this email and ensure your account is secure.'))
            ->salutation(__('Thank you,').'<br>'.$brand);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'code' => $this->code,
            'expires_at' => now()->addMinutes($this->expiryMinutes),
        ];
    }
}
