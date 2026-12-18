<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SynDB\Modules\Academy\Factories\CourseModuleFactory;

class CourseModule extends Model
{
    use HasFactory;

    protected $table = 'academy_course_modules';

    protected $fillable = ['course_version_id', 'title', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    protected static function newFactory(): CourseModuleFactory
    {
        return CourseModuleFactory::new();
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(CourseVersion::class, 'course_version_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }
}
