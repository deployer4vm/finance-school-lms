@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Order Details · Finance School')
    <section class="fs-page fs-section">
        <a class="fs-text-link" href="{{ route('commerce.orders.index') }}">Back to orders</a>
        <header class="fs-page-heading"><h1>{{ $order->productTitle() }}</h1></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel space-y-4">
            <h2>{{ $order->status === 'paid' ? 'Payment receipt' : 'Order details' }}</h2>
            <dl class="grid gap-4 sm:grid-cols-2">
                <div><dt>Reference</dt><dd class="break-all">{{ $order->public_id }}</dd></div>
                <div><dt>Status</dt><dd>{{ Str::headline($order->status) }}</dd></div>
                @if($order->paid_at)<div><dt>Paid at</dt><dd>{{ $order->paid_at->format('d M Y H:i T') }}</dd></div>@endif
                @if($order->access_starts_at)<div><dt>Access starts</dt><dd>{{ $order->access_starts_at->format('d M Y H:i T') }}</dd></div>@endif
                @if($order->access_ends_at)<div><dt>Access ends</dt><dd>{{ $order->access_ends_at->format('d M Y H:i T') }}</dd></div>@endif
            </dl>
            @include('commerce::orders.price-summary', ['product' => $order->product_snapshot, 'amount' => $order->amount_minor])
            @if($order->status === 'pending' && $isHub)
                @if($order->hub_instructions)
                    <dl class="space-y-2">
                        <div><dt>Virtual account</dt><dd>{{ $order->hub_instructions['number'] }}</dd></div>
                        <div><dt>Bank channel</dt><dd>{{ $order->hub_instructions['channel'] }}</dd></div>
                        @if($order->hub_instructions['expires_at'])<div><dt>Payment expires at</dt><dd>{{ $order->hub_instructions['expires_at'] }}</dd></div>@endif
                    </dl>
                @endif
                @if($hubCanLoad)
                    <form method="POST" action="{{ route('commerce.orders.payment', $order->public_id) }}">
                        @csrf
                        <button class="fs-button fs-button-primary" type="submit">{{ $order->hub_order_id ? 'Check payment status' : 'Get payment instructions' }}</button>
                    </form>
                @endif
            @elseif($order->status === 'payment_review')
                <p>Payment received. Course access is under review.</p>
                <a class="fs-text-link" href="{{ route('academy.support.index') }}">Contact support</a>
            @elseif($order->status === 'pending')
                <p>A finance operator can confirm this sandbox order in Admin.</p>
            @elseif(in_array($order->status, ['paid', 'activated'], true))
                <a class="fs-button fs-button-primary" href="{{ route(match($order->product_type) {
                    'course' => 'academy.courses.show', 'path' => 'academy.paths.show', 'ebook' => 'academy.resources.read', default => 'academy.courses.index',
                }, $order->product_type === 'subscription' ? [] : $order->product_key) }}">{{ $order->product_type === 'ebook' ? 'Read e-book' : 'Open learning catalog' }}</a>
            @endif
            @if ($order->status === 'pending' && $order->hub_request === null)
                <form method="POST" action="{{ route('commerce.orders.cancel', $order->public_id) }}">
                    @csrf
                    <button class="fs-button fs-button-outline" type="submit">Cancel draft order</button>
                </form>
            @endif
        </div>
    </section>
@endcomponent
