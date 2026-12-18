<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use SynDB\Modules\Academy\Factories\LessonAssetFactory;

class LessonAsset extends Model
{
    use HasFactory;

    protected $table = 'academy_lesson_assets';

    protected $fillable = ['path', 'original_name', 'mime_type', 'size_bytes', 'created_by'];

    protected static function newFactory(): LessonAssetFactory
    {
        return LessonAssetFactory::new();
    }
}
