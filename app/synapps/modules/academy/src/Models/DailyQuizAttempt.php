<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;

class DailyQuizAttempt extends Model
{
    protected $table = 'academy_daily_quiz_attempts';

    protected $fillable = ['user_id', 'answer_index', 'is_correct'];

    protected function casts(): array
    {
        return ['answer_index' => 'integer', 'is_correct' => 'boolean'];
    }
}
