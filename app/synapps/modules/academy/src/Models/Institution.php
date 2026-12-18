<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use VmEngine\SynAuth\Models\User;

class Institution extends Model
{
    protected $table = 'academy_institutions';

    protected $fillable = ['name', 'slug'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'academy_institution_members')->withPivot('role', 'cohort')->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(InstitutionInvitation::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(InstitutionPackage::class);
    }
}
