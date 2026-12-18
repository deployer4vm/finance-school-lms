<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use VmEngine\SynAuth\Models\User;

/**
 * Security notice: a passkey was added to the account.
 */
class PasskeyAdded extends Notification
{
    public function __construct(
        public string $passkeyName,
        public ?string $ipAddress,
        public ?string $userAgent,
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
            ->subject(__('synauth::passkeys.mail.added.subject', ['app' => $brand]))
            ->greeting(__('synauth::passkeys.mail.greeting', ['name' => $notifiable->name]))
            ->line(__('synauth::passkeys.mail.added.intro', ['name' => $this->passkeyName]))
            ->line(__('synauth::passkeys.mail.details', [
                'time' => now()->toDayDateTimeString(),
                'ip' => $this->ipAddress ?? '-',
                'browser' => $this->userAgent ?? '-',
            ]))
            ->action(__('synauth::passkeys.mail.action'), route('auth.profile.security'))
            ->line(__('synauth::passkeys.mail.added.warning'));
    }
}
