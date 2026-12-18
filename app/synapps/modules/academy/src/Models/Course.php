<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use SynDB\Modules\Academy\Factories\CourseFactory;
use VmEngine\SynAuth\Models\User;

class Course extends Model
{
    use HasFactory;

    protected $table = 'academy_courses';

    protected $fillable = ['public_id', 'slug', 'status', 'created_by'];

    protected function casts(): array
    {
        return [];
    }

    protected static function newFactory(): CourseFactory
    {
        return CourseFactory::new();
    }

    public function accessCodes(): HasMany
    {
        return $this->hasMany(CourseAccessCode::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CourseVersion::class);
    }

    #[Scope]
    protected function inCatalog(Builder $query): void
    {
        $query->where('status', 'published')->whereHas('publishedVersion');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(CourseVersion::class)->ofMany(['version' => 'max', 'id' => 'max']);
    }

    public function publishedVersion(): HasOne
    {
        return $this->hasOne(CourseVersion::class)->ofMany(['version' => 'max', 'id' => 'max'], fn (Builder $query) => $query->whereNotNull('published_at')->where('published_at', '<=', now()));
    }

    public function reviewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'academy_course_reviewers')->withTimestamps();
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'academy_course_instructors')->withTimestamps();
    }
}
