<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SynDB\Modules\Academy\Factories\AssessmentFactory;

class Assessment extends Model
{
    use HasFactory;

    public const FINAL = 'final';

    public const PRETEST = 'pretest';

    public const MODULE = 'module';

    public const ORDERED = 'ordered';

    public const SHUFFLED = 'shuffled';

    public const RANDOM = 'random';

    public const MODULE_POOL = 'module_pool';

    public const BEST = 'best';

    public const LATEST = 'latest';

    protected $table = 'academy_assessments';

    protected $fillable = [
        'course_version_id', 'kind', 'course_module_id', 'required_for_completion', 'title', 'passing_percentage',
        'max_attempts', 'cooldown_minutes', 'time_limit_minutes', 'score_policy', 'question_mode', 'questions_per_attempt',
    ];

    protected function casts(): array
    {
        return ['required_for_completion' => 'boolean', 'questions_per_attempt' => 'integer'];
    }

    public static function questionModes(string $kind): array
    {
        $modes = [
            self::ORDERED => 'Use the order below',
            self::SHUFFLED => 'Shuffle all questions',
            self::RANDOM => 'Draw from this assessment',
        ];

        if ($kind === self::FINAL) {
            $modes[self::MODULE_POOL] = 'Draw from Module Quizzes';
        }

        return $modes;
    }

    public function drawsSample(): bool
    {
        return in_array($this->question_mode, [self::RANDOM, self::MODULE_POOL], true);
    }

    protected static function newFactory(): AssessmentFactory
    {
        return AssessmentFactory::new();
    }

    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class)->orderBy('position')->orderBy('id');
    }
}
