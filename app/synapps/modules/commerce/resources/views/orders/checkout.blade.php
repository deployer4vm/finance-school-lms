@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Checkout · Finance School')
    @php
        $back = match ($type) {
            'course' => route('academy.courses.show', $slug),
            'path' => route('academy.paths.show', $slug),
            'ebook' => route('academy.resources.show', $slug),
            default => route('academy.plans.index'),
        };
    @endphp
    <section class="fs-page fs-learner-sheet">
        <a class="fs-text-link" href="{{ $back }}">Back to product</a>
        <header class="fs-page-heading"><h1>Checkout</h1><p>{{ $product['title'] }}</p></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel space-y-4">
            @if (!$existing && (($product['subtotal_minor'] ?? $product['amount_minor']) > 0))
                <form method="GET" action="{{ route('commerce.checkout.preview', [$type, $slug]) }}" class="flex flex-wrap items-end gap-3">
                    <div class="min-w-0 grow basis-48 space-y-1">
                        <label for="checkout-voucher" class="block text-sm font-medium">Voucher</label>
                        <input id="checkout-voucher" name="voucher" value="{{ $voucher }}" maxlength="40" class="form-input block w-full" spellcheck="false">
                    </div>
                    <button class="fs-button fs-button-outline" type="submit">Apply voucher</button>
                    @if ($voucher)
                        <a class="fs-text-link self-end pb-2" href="{{ route('commerce.checkout.preview', [$type, $slug]) }}">Remove voucher</a>
                    @endif
                </form>
            @endif
            @if ($voucherIssue)
                <p role="alert">{{ $voucherIssue }}</p>
            @endif

            @include('commerce::orders.price-summary', ['product' => $product, 'amount' => $product['amount_minor']])

            @if ($existing)
                <p class="text-sm">The total is saved on your existing order.</p>
                <a class="fs-button fs-button-primary" href="{{ route('commerce.orders.show', $existing->public_id) }}">Open existing order</a>
            @elseif (!$voucherIssue)
                <form method="POST" action="{{ route('commerce.checkout.store', [$type, $slug]) }}">
                    @csrf
                    @if (isset($product['voucher_code']))<input type="hidden" name="voucher" value="{{ $product['voucher_code'] }}">@endif
                    <input type="hidden" name="expected_amount_minor" value="{{ $product['amount_minor'] }}">
                    <button class="fs-button fs-button-primary" type="submit">{{ $product['amount_minor'] === 0 ? 'Activate access' : 'Place order' }}</button>
                </form>
            @endif
        </div>
    </section>
@endcomponent
