<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use SynDB\Modules\Academy\Factories\LearningPathVersionFactory;

class LearningPathVersion extends Model
{
    use HasFactory;

    public const DRAFT = 'draft';

    public const IN_REVIEW = 'in_review';

    public const CHANGES_REQUESTED = 'changes_requested';

    public const APPROVED = 'approved';

    protected $table = 'academy_learning_path_versions';

    protected $fillable = [
        'learning_path_id', 'version', 'title', 'overview', 'overview_html', 'published_at', 'ordered_progress',
        'category', 'difficulty', 'estimated_minutes', 'learning_outcomes', 'target_audience', 'prerequisites',
        'requires_review', 'review_status', 'review_round', 'submitted_by', 'reviewed_by',
        'submitted_at', 'reviewed_at', 'review_note',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'immutable_datetime', 'estimated_minutes' => 'integer', 'ordered_progress' => 'boolean',
            'requires_review' => 'boolean', 'review_round' => 'integer',
            'submitted_at' => 'immutable_datetime', 'reviewed_at' => 'immutable_datetime',
        ];
    }

    public function editorialStatus(): string
    {
        return $this->published_at ? 'published' : $this->review_status;
    }

    public function isEditable(): bool
    {
        return $this->published_at === null && in_array($this->review_status, [self::DRAFT, self::CHANGES_REQUESTED], true);
    }

    public function canPublish(): bool
    {
        return $this->published_at === null
            && ($this->review_status === self::APPROVED || ($this->review_status === self::DRAFT && ! $this->requires_review));
    }

    protected static function newFactory(): LearningPathVersionFactory
    {
        return LearningPathVersionFactory::new();
    }

    public function path(): BelongsTo
    {
        return $this->belongsTo(LearningPath::class, 'learning_path_id');
    }

    public function publicCourses(): BelongsToMany
    {
        return $this->courses()->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereHas('course', fn ($query) => $query->inCatalog());
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(CourseVersion::class, 'academy_learning_path_courses', 'learning_path_version_id', 'course_version_id')->withPivot(['position', 'mandatory'])->withTimestamps()->orderByPivot('position')->orderBy('academy_course_versions.id');
    }
}
