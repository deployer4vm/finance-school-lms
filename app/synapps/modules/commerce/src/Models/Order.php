<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $table = 'commerce_orders';

    protected $fillable = [
        'public_id', 'user_id', 'product_type', 'product_key', 'status', 'currency', 'amount_minor',
        'product_snapshot', 'subscription_id', 'voucher_id', 'academy_resource_id', 'paid_at', 'access_starts_at', 'access_ends_at',
        'payment_provider', 'hub_order_id', 'hub_request', 'hub_instructions', 'hub_checked_at',
    ];

    protected $hidden = ['hub_request', 'hub_instructions'];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer', 'product_snapshot' => 'array', 'paid_at' => 'immutable_datetime',
            'access_starts_at' => 'immutable_datetime', 'access_ends_at' => 'immutable_datetime',
            'hub_request' => 'encrypted:array', 'hub_instructions' => 'encrypted:array', 'hub_checked_at' => 'immutable_datetime',
        ];
    }

    #[Scope]
    protected function activeEbookAccess(Builder $query, int $userId, ?int $resourceId = null): void
    {
        $time = now();
        $query->where('user_id', $userId)->where('product_type', 'ebook')->whereNotNull('academy_resource_id')
            ->when($resourceId !== null, fn (Builder $orders) => $orders->where('academy_resource_id', $resourceId))
            ->whereIn('status', ['paid', 'activated'])->where('access_starts_at', '<=', $time)
            ->where(fn (Builder $orders) => $orders->whereNull('access_ends_at')->orWhere('access_ends_at', '>', $time));
    }

    public function productTitle(): string
    {
        $title = $this->product_snapshot['title'] ?? null;

        return is_string($title) && trim($title) !== '' ? $title : Str::headline($this->product_key);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    public function grantSource(): string
    {
        return 'commerce-order:'.$this->public_id;
    }
}
