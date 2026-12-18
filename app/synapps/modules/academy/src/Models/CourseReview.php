<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;

class CourseReview extends Model
{
    protected $table = 'academy_course_reviews';

    protected $fillable = ['course_id', 'user_id', 'rating', 'comment', 'share_comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'share_comment' => 'boolean'];
    }
}
