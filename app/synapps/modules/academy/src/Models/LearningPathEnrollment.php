<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SynDB\Modules\Academy\Factories\LearningPathEnrollmentFactory;
use VmEngine\SynAuth\Models\User;

class LearningPathEnrollment extends Model
{
    use HasFactory;

    protected $table = 'academy_learning_path_enrollments';

    protected $fillable = ['user_id', 'learning_path_id', 'learning_path_version_id'];

    protected static function newFactory(): LearningPathEnrollmentFactory
    {
        return LearningPathEnrollmentFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function path(): BelongsTo
    {
        return $this->belongsTo(LearningPath::class, 'learning_path_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(LearningPathVersion::class, 'learning_path_version_id');
    }
}
