<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyQuiz extends Model
{
    protected $table = 'academy_daily_quizzes';

    protected $fillable = ['quiz_date', 'question', 'choices', 'correct_index', 'explanation', 'is_published'];

    protected $hidden = ['correct_index', 'explanation'];

    protected function casts(): array
    {
        return ['choices' => 'array', 'correct_index' => 'integer', 'is_published' => 'boolean'];
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(DailyQuizAttempt::class);
    }
}
