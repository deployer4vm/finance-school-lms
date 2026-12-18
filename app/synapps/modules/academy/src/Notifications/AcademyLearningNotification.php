<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Notifications;

use Illuminate\Notifications\Notification;

class AcademyLearningNotification extends Notification
{
    public function __construct(
        private string $title,
        private string $message,
        private string $url,
        private string $icon,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{title: string, message: string, url: string, icon: string} */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url, 'icon' => $this->icon];
    }
}
