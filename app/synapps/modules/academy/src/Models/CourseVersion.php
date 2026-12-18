<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use SynDB\Modules\Academy\Factories\CourseVersionFactory;

class CourseVersion extends Model
{
    use HasFactory;

    public const WORKFLOW_LABELS = [
        'draft' => 'Draft',
        'in_review' => 'In review',
        'approved' => 'Approved',
        'published' => 'Published',
    ];

    protected $table = 'academy_course_versions';

    protected $fillable = [
        'course_id', 'version', 'title', 'overview', 'overview_html', 'completion_rules', 'published_at', 'workflow_status',
        'submitted_by', 'reviewed_by', 'submitted_at', 'reviewed_at', 'review_note',
        'category', 'difficulty', 'estimated_minutes', 'learning_outcomes', 'target_audience', 'prerequisites',
    ];

    public const WORKFLOW_ACTIONS = [
        'submit' => 'Submitted for review',
        'approve' => 'Approved',
        'request_changes' => 'Changes requested',
        'publish' => 'Published',
        'create_revision' => 'Revision created',
        'withdraw' => 'Submission withdrawn',
    ];

    public function requiresCourseReview(): bool
    {
        return (bool) ($this->completion_rules['review_required'] ?? false);
    }

    public function isEditable(): bool
    {
        return $this->published_at === null && $this->workflow_status === 'draft';
    }

    protected function casts(): array
    {
        return ['completion_rules' => 'array', 'published_at' => 'immutable_datetime', 'submitted_at' => 'immutable_datetime', 'reviewed_at' => 'immutable_datetime', 'estimated_minutes' => 'integer'];
    }

    protected static function newFactory(): CourseVersionFactory
    {
        return CourseVersionFactory::new();
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function assessment(): HasOne
    {
        return $this->hasOne(Assessment::class)->where('kind', Assessment::FINAL);
    }

    public function pretest(): HasOne
    {
        return $this->hasOne(Assessment::class)->where('kind', Assessment::PRETEST);
    }

    public function practicalAssignment(): HasOne
    {
        return $this->hasOne(PracticalAssignment::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('position')->orderBy('id');
    }
}
