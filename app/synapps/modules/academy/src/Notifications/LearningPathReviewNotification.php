<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Notifications;

use Illuminate\Notifications\Notification;

class LearningPathReviewNotification extends Notification
{
    public function __construct(
        private string $title,
        private string $pathTitle,
        private string $publicId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->pathTitle,
            'url' => route('backend.academy.paths.edit', $this->publicId, absolute: false),
            'icon' => 'ph ph-path',
        ];
    }
}
