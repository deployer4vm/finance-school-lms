<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VmEngine\SynAuth\Models\User;

class LiveSessionRegistration extends Model
{
    public const STATUS_LABELS = [
        'present' => 'Present', 'absent' => 'Absent', 'excused' => 'Excused',
    ];

    public $timestamps = false;

    protected $table = 'academy_resource_registrations';

    protected $fillable = [
        'resource_id', 'user_id', 'registered_at', 'first_join_at', 'attendance_status',
        'attendance_marked_at', 'attendance_marked_by',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'immutable_datetime',
            'first_join_at' => 'immutable_datetime',
            'attendance_marked_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendanceLabel(): string
    {
        return self::STATUS_LABELS[$this->attendance_status] ?? 'Unmarked';
    }
}
