<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SynDB\Modules\Academy\Factories\AssessmentAttemptFactory;

class AssessmentAttempt extends Model
{
    use HasFactory;

    protected $table = 'academy_assessment_attempts';

    protected $fillable = ['assessment_id', 'enrollment_id', 'attempt_number', 'status', 'snapshot', 'answers', 'started_at', 'expires_at', 'finished_at', 'correct_count', 'score_basis_points', 'passed'];

    protected $hidden = ['snapshot', 'answers'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'answers' => 'array', 'started_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime', 'passed' => 'boolean'];
    }

    protected static function newFactory(): AssessmentAttemptFactory
    {
        return AssessmentAttemptFactory::new();
    }
}
