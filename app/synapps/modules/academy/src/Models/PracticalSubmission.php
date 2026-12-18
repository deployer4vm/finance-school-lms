<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PracticalSubmission extends Model
{
    protected $table = 'academy_practical_submissions';

    protected $fillable = ['enrollment_id', 'revision', 'status', 'response', 'file_path', 'reviewer_id', 'feedback', 'reviewed_at', 'score', 'grading_details'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'immutable_datetime', 'score' => 'integer', 'grading_details' => 'array'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(PracticalAssignment::class, 'practical_assignment_id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
