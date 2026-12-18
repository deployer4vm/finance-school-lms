<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstitutionPackage extends Model
{
    protected $table = 'academy_institution_packages';

    protected $fillable = ['course_id', 'capacity', 'due_date'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'due_date' => 'immutable_date'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(InstitutionSeat::class, 'package_id');
    }
}
