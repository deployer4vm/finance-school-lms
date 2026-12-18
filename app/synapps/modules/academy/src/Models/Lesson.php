<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SynDB\Modules\Academy\Factories\LessonFactory;

class Lesson extends Model
{
    use HasFactory;

    protected $table = 'academy_lessons';

    protected $fillable = ['course_module_id', 'title', 'type', 'body', 'body_html', 'position', 'mandatory', 'is_preview', 'config', 'asset_id'];

    protected function casts(): array
    {
        return ['mandatory' => 'boolean', 'is_preview' => 'boolean', 'config' => 'array'];
    }

    protected static function newFactory(): LessonFactory
    {
        return LessonFactory::new();
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(LessonAsset::class, 'asset_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }
}
