<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use VmEngine\SynAuth\Models\User;

/**
 * Security notice: one or more passkeys were removed, by the user or by an administrator.
 */
class PasskeyRemoved extends Notification
{
    /**
     * @param  list<string>  $passkeyNames
     */
    public function __construct(
        public array $passkeyNames,
        public bool $removedByAdministrator,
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
        $intro = $this->removedByAdministrator ? 'intro_by_admin' : 'intro_by_you';

        return (new MailMessage)
            ->subject(__('synauth::passkeys.mail.removed.subject', ['app' => $brand]))
            ->greeting(__('synauth::passkeys.mail.greeting', ['name' => $notifiable->name]))
            ->line(__('synauth::passkeys.mail.removed.'.$intro, ['names' => implode(', ', $this->passkeyNames)]))
            ->line(__('synauth::passkeys.mail.details', [
                'time' => now()->toDayDateTimeString(),
                'ip' => request()->ip() ?? '-',
                'browser' => request()->userAgent() ?? '-',
            ]))
            ->action(__('synauth::passkeys.mail.action'), route('auth.profile.security'))
            ->line(__('synauth::passkeys.mail.removed.outro'));
    }
}
