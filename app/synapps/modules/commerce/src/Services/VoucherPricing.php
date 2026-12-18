<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Services;

use Illuminate\Validation\ValidationException;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\Voucher;

class VoucherPricing
{
    /** @return array{array, ?Voucher} */
    public function quote(array $product, string $type, ?string $code, bool $lock = false): array
    {
        if ($code === null) {
            return [$product, null];
        }

        $voucher = Voucher::where('code', strtoupper($code))->when($lock, fn ($query) => $query->lockForUpdate())->first();
        $applicable = $voucher && ($voucher->product_type === null
            || ($voucher->product_type === $type && $voucher->target_id === $product['target_id']));
        if (! $applicable || $voucher->status() !== 'Active' || $product['amount_minor'] <= 0
            || $product['currency'] !== 'IDR' || $product['amount_minor'] % 100 !== 0) {
            throw ValidationException::withMessages(['voucher' => 'This voucher is unavailable for the selected product.']);
        }

        $subtotal = $product['amount_minor'];
        $discount = $voucher->discount_type === 'percentage'
            ? intdiv(intdiv($subtotal, 100) * $voucher->discount_value, 100) * 100
            : $voucher->discount_value * 100;
        $discount = min($subtotal, $discount);
        if ($discount === 0) {
            throw ValidationException::withMessages(['voucher' => 'This voucher does not reduce the price of this product.']);
        }

        $product['amount_minor'] = $subtotal - $discount;
        $product['subtotal_minor'] = $subtotal;
        $product['discount_minor'] = $discount;
        $product['voucher_code'] = $voucher->code;

        return [$product, $voucher];
    }

    public function ensureCapacity(?Voucher $voucher, ?Order $replaceableDraft, bool $lock = false): void
    {
        if ($voucher?->max_uses === null) {
            return;
        }

        $allocations = $voucher->allocatedOrders();
        if ($replaceableDraft?->status === 'pending' && $replaceableDraft->hub_request === null) {
            $allocations->whereKeyNot($replaceableDraft->id);
        }

        $lastAllowed = $allocations->orderBy('id')->offset($voucher->max_uses - 1)
            ->when($lock, fn ($query) => $query->lockForUpdate())->first(['id']);
        if ($lastAllowed !== null) {
            throw ValidationException::withMessages(['voucher' => 'This voucher has reached its allocation limit.']);
        }
    }
}
