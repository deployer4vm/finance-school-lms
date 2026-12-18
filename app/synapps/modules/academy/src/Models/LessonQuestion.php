<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LessonQuestion extends Model
{
    public const STATUS_LABELS = ['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed'];

    protected $table = 'academy_lesson_questions';

    protected $fillable = [
        'public_id', 'enrollment_id', 'lesson_id', 'submission_token', 'body',
        'answered_at', 'shared_at', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'enrollment_id' => 'integer', 'lesson_id' => 'integer',
            'answered_at' => 'immutable_datetime', 'shared_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(LessonAnswer::class, 'question_id');
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->closed_at !== null => self::STATUS_LABELS['closed'],
            $this->answered_at !== null => self::STATUS_LABELS['answered'],
            default => self::STATUS_LABELS['open'],
        };
    }
}
