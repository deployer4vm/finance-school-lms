<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PracticalAssignment extends Model
{
    protected $table = 'academy_practical_assignments';

    protected $fillable = ['title', 'instructions', 'instructions_html', 'required', 'minimum_score', 'rubric'];

    protected function casts(): array
    {
        return ['required' => 'boolean', 'minimum_score' => 'integer', 'rubric' => 'array'];
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(PracticalSubmission::class);
    }
}
