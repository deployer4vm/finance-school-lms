@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Vouchers · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading"><div><h1>Vouchers</h1></div></header>
        @include('theme::partials.form-feedback')

        @if ($canEdit)
            <section class="fs-panel fs-editor-panel space-y-3" aria-labelledby="new-voucher">
                <h2 class="text-lg font-semibold" id="new-voucher">New voucher</h2>
                <form method="POST" action="{{ route('backend.commerce.vouchers.store') }}" class="space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <label class="block">Code
                            <input name="code" class="fs-select mt-1 block w-full" maxlength="40" value="{{ old('code') }}" required>
                        </label>
                        <label class="block">Product
                            <select name="product" class="fs-select mt-1 block w-full">
                                <option value="all">Any paid product</option>
                                @foreach ($targets as $key => $label)<option value="{{ $key }}" @selected(old('product') === $key)>{{ $label }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block">Discount type
                            <select name="discount_type" class="fs-select mt-1 block w-full">
                                <option value="percentage" @selected(old('discount_type') === 'percentage')>Percentage</option>
                                <option value="fixed" @selected(old('discount_type') === 'fixed')>Fixed amount (IDR)</option>
                            </select>
                        </label>
                        <label class="block">Discount value
                            <input type="number" name="discount_value" min="1" max="1000000000" value="{{ old('discount_value') }}" class="fs-select mt-1 block w-full" required>
                        </label>
                        <label class="block">Validity (days)
                            <input type="number" name="valid_days" min="1" max="365" value="{{ old('valid_days', 30) }}" class="fs-select mt-1 block w-full" required>
                        </label>
                        <label class="block">Maximum allocations (optional)
                            <input type="number" name="max_uses" min="1" max="1000000" value="{{ old('max_uses') }}" class="fs-select mt-1 block w-full">
                        </label>
                    </div>
                    <p class="text-sm">Pending orders reserve an allocation. An issued payment invoice keeps its allocation for reconciliation.</p>
                    <button class="fs-button fs-button-primary" type="submit">Create voucher</button>
                </form>
            </section>
        @endif

        <section class="fs-panel">
            @if ($vouchers->isEmpty())
                <div class="fs-table-empty"><p>No vouchers yet.</p></div>
            @else
                <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Vouchers">
                    <table class="fs-table">
                        <thead><tr><th scope="col">Code</th><th scope="col">Product</th><th scope="col">Discount</th><th scope="col">Allocations</th><th scope="col">Expires (UTC)</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                        <tbody>
                            @foreach ($vouchers as $voucher)
                                <tr>
                                    <th scope="row">{{ $voucher->code }}</th>
                                    <td>{{ $voucher->product_type === null ? 'Any paid product' : ($targets[$voucher->product_type.':'.$voucher->target_id] ?? 'Unavailable product') }}</td>
                                    <td>{{ $voucher->discount_type === 'percentage' ? $voucher->discount_value.'%' : \SynApps\Modules\Commerce\Services\CurrencyAmount::idr($voucher->discount_value * 100) }}</td>
                                    <td>{{ $voucher->allocated_orders_count }}{{ $voucher->max_uses === null ? '' : ' / '.$voucher->max_uses }}</td>
                                    <td>{{ $voucher->expires_at->format('d M Y H:i') }}</td>
                                    <td><span class="fs-status">{{ $voucher->status() }}</span></td>
                                    <td>
                                        @if ($canEdit && $voucher->status() === 'Active')
                                            <form method="POST" action="{{ route('backend.commerce.vouchers.disable', $voucher->id) }}">
                                                @csrf
                                                <button class="fs-button fs-button-outline" type="submit">Disable</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        {{ $vouchers->links() }}
    </section>
@endcomponent
