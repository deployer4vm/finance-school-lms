<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SynDB\Modules\Academy\Factories\EnrollmentFactory;
use VmEngine\SynAuth\Models\User;

class Enrollment extends Model
{
    use HasFactory;

    protected $table = 'academy_enrollments';

    protected $fillable = ['user_id', 'course_id', 'course_version_id', 'status', 'active_slot', 'started_at', 'completed_at', 'last_lesson_id'];

    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $enrollment): void {
            $enrollment->active_slot = $enrollment->status === 'cancelled' ? null : 1;
        });
    }

    protected static function newFactory(): EnrollmentFactory
    {
        return EnrollmentFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(CourseVersion::class, 'course_version_id');
    }
}
