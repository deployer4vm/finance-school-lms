<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VmEngine\SynAuth\Models\User;

class LessonAnswer extends Model
{
    protected $table = 'academy_lesson_answers';

    protected $fillable = ['question_id', 'author_id', 'submission_token', 'body'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
