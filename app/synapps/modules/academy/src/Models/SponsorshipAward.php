<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VmEngine\SynAuth\Models\User;

class SponsorshipAward extends Model
{
    protected $table = 'academy_sponsorship_awards';

    protected $fillable = ['user_id', 'awarded_at', 'ends_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['awarded_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(SponsorshipProgram::class, 'sponsorship_program_id');
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sourceKey(): string
    {
        return 'sponsored-access:'.$this->id;
    }
}
