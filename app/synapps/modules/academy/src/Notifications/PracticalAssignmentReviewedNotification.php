<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Notifications;

use Illuminate\Notifications\Notification;

class PracticalAssignmentReviewedNotification extends Notification
{
    public function __construct(
        private int $enrollmentId,
        private string $assignmentTitle,
        private bool $approved,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->approved ? 'Assignment approved' : 'Assignment changes requested',
            'message' => $this->assignmentTitle,
            'url' => route('academy.practical.show', $this->enrollmentId, absolute: false),
            'icon' => 'ph ph-clipboard-text',
        ];
    }
}
