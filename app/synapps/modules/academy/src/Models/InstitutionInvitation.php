<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstitutionInvitation extends Model
{
    public const VALID_DAYS = 14;

    protected $table = 'academy_institution_invitations';

    protected $fillable = [
        'public_id', 'institution_id', 'email', 'cohort', 'invited_by', 'accepted_by',
        'expires_at', 'accepted_at', 'revoked_at', 'email_requested_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted_by' => 'integer',
            'expires_at' => 'immutable_datetime', 'accepted_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime', 'email_requested_at' => 'immutable_datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && $this->revoked_at === null && $this->expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'Accepted',
            $this->revoked_at !== null => 'Revoked',
            $this->expires_at->lte(now()) => 'Expired',
            default => 'Pending',
        };
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
