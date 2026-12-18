@php($idr = \SynApps\Modules\Commerce\Services\CurrencyAmount::idr(...))
<dl class="space-y-2" aria-label="Order pricing">
    @if (isset($product['discount_minor']))
        <div class="flex flex-wrap justify-between gap-2"><dt>Subtotal</dt><dd>{{ $idr($product['subtotal_minor']) }}</dd></div>
        <div class="flex flex-wrap justify-between gap-2"><dt>Discount · {{ $product['voucher_code'] }}</dt><dd>−{{ $idr($product['discount_minor']) }}</dd></div>
    @endif
    <div class="flex flex-wrap justify-between gap-2 font-semibold"><dt>Total</dt><dd>{{ $idr($amount) }}</dd></div>
</dl>
