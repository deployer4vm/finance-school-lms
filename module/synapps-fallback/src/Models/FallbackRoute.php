<?php

declare(strict_types=1);

namespace VmEngine\SynFallback\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use VmEngine\Synapse\Traits\WithDeleteToken;

/**
 * @property int $id
 * @property string $slug
 * @property string $handler
 * @property string $handler_type
 * @property string $module
 * @property array<string, mixed>|null $params
 * @property bool $is_active
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class FallbackRoute extends Model
{
    /** @use HasFactory<Factory<FallbackRoute>> */
    use HasFactory;

    use WithDeleteToken;

    protected $table = 'fallback_routes';

    protected $fillable = [
        'slug',
        'handler',
        'handler_type',
        'module',
        'params',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
