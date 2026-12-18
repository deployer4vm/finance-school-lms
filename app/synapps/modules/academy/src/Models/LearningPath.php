<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use SynDB\Modules\Academy\Factories\LearningPathFactory;

class LearningPath extends Model
{
    use HasFactory;

    protected $table = 'academy_learning_paths';

    protected $fillable = ['public_id', 'slug', 'status', 'created_by'];

    protected function casts(): array
    {
        return [];
    }

    protected static function newFactory(): LearningPathFactory
    {
        return LearningPathFactory::new();
    }

    #[Scope]
    protected function inCatalog(Builder $query): void
    {
        $query->where('status', 'published')->whereHas('publishedVersion');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(LearningPathVersion::class)->ofMany(['version' => 'max', 'id' => 'max']);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(LearningPathEnrollment::class);
    }

    public function publishedVersion(): HasOne
    {
        return $this->hasOne(LearningPathVersion::class)->ofMany(
            ['version' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->whereNotNull('published_at')->where('published_at', '<=', now()),
        );
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LearningPathVersion::class);
    }
}
