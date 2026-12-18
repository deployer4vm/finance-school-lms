@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'My Orders · Finance School')
    <section class="fs-page fs-section">
        <header class="fs-page-heading"><h1>My Orders</h1></header>
        <div class="fs-panel fs-table-scroll">
            <table class="fs-table">
                <thead><tr><th scope="col">Product</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col">Date</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                @forelse($orders as $order)
                    <tr>
                        <th scope="row">{{ $order->productTitle() }}</th>
                        <td>{{ \SynApps\Modules\Commerce\Services\CurrencyAmount::idr($order->amount_minor) }}</td>
                        <td>{{ Str::headline($order->status) }}</td>
                        <td>{{ $order->created_at->format('d M Y') }}</td>
                        <td><a class="fs-text-link" href="{{ route('commerce.orders.show', $order->public_id) }}">View order</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No orders yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    </section>
@endcomponent
