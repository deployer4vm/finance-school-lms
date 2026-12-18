<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VmEngine\SynAuth\Models\User;

class SupportTicket extends Model
{
    public const CATEGORIES = ['account', 'learning', 'payment', 'technical', 'other'];

    public const STATUSES = ['open', 'in_progress', 'resolved'];

    protected $table = 'academy_support_tickets';

    protected $fillable = ['public_id', 'user_id', 'category', 'subject', 'body', 'status', 'reply', 'handled_by'];

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
