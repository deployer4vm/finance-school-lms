<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SynDB\Modules\Academy\Factories\AssessmentQuestionFactory;

class AssessmentQuestion extends Model
{
    use HasFactory;

    public const CONTENT_FIELDS = ['prompt', 'choices', 'correct_index', 'explanation'];

    protected $table = 'academy_assessment_questions';

    protected $fillable = ['assessment_id', 'bank_item_id', 'prompt', 'choices', 'correct_index', 'explanation', 'position', 'points'];

    protected $hidden = ['correct_index', 'explanation'];

    protected function casts(): array
    {
        return ['choices' => 'array', 'points' => 'integer'];
    }

    protected static function newFactory(): AssessmentQuestionFactory
    {
        return AssessmentQuestionFactory::new();
    }
}
