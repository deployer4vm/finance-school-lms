<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    public const CODE_PATTERN = '/\A[A-Z0-9][A-Z0-9_-]{2,39}\z/i';

    protected $table = 'commerce_vouchers';

    protected $fillable = ['code', 'product_type', 'target_id', 'discount_type', 'discount_value', 'max_uses', 'expires_at', 'disabled_at'];

    protected function casts(): array
    {
        return [
            'target_id' => 'integer', 'discount_value' => 'integer', 'max_uses' => 'integer',
            'expires_at' => 'immutable_datetime', 'disabled_at' => 'immutable_datetime',
        ];
    }

    public function allocatedOrders(): HasMany
    {
        return $this->hasMany(Order::class)->where(fn (Builder $orders) => $orders
            ->whereIn('status', ['pending', 'payment_review', 'paid', 'activated', 'refunded'])
            ->orWhereNotNull('hub_request'));
    }

    public function status(): string
    {
        return match (true) {
            $this->disabled_at !== null => 'Disabled',
            $this->expires_at->lte(now()) => 'Expired',
            default => 'Active',
        };
    }
}
