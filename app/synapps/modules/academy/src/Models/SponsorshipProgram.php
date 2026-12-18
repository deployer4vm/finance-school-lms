<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SponsorshipProgram extends Model
{
    public const STATUSES = ['draft', 'active', 'closed'];

    protected $table = 'academy_sponsorship_programs';

    protected $fillable = ['public_id', 'course_id', 'title', 'sponsor_reference', 'status', 'capacity', 'access_days', 'show_public_report'];

    protected $hidden = ['sponsor_reference'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'access_days' => 'integer', 'show_public_report' => 'boolean'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(SponsorshipAward::class);
    }
}
