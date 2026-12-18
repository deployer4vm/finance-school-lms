@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Orders · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div><h1>Orders</h1><p>Review order status and payment history.</p></div>
        </header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel space-y-4">
            <form method="GET" action="{{ route('backend.commerce.orders.index') }}" class="fs-refine">
                <label>Status<select class="mt-1 block rounded border px-2 py-1" name="status"><option value="">All statuses</option>
                    @foreach(['pending','paid','activated','cancelled','refunded','failed','expired','payment_review'] as $option)
                        <option value="{{ $option }}" @selected($status === $option)>{{ Str::headline($option) }}</option>
                    @endforeach
                </select></label>
                <button type="submit" class="fs-button fs-button-outline">Filter</button>
            </form>
            <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Orders and payment activity">
                <table class="fs-table fs-record-table" role="table">
                    <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Order</th><th scope="col" role="columnheader">Total</th><th scope="col" role="columnheader">Status</th><th scope="col" role="columnheader">Activity</th><th scope="col" role="columnheader">Actions</th></tr></thead>
                    <tbody role="rowgroup">
                    @forelse($orders as $order)
                        <tr role="row">
                            <th scope="row" role="rowheader">{{ $order->productTitle() }}<small>{{ $order->public_id }}</small></th>
                            <td role="cell">
                                <span class="fs-record-label" aria-hidden="true">Total</span>
                                {{ \SynApps\Modules\Commerce\Services\CurrencyAmount::idr($order->amount_minor) }}
                                @if (isset($order->product_snapshot['voucher_code']))
                                    <small>{{ $order->product_snapshot['voucher_code'] }} · −{{ \SynApps\Modules\Commerce\Services\CurrencyAmount::idr($order->product_snapshot['discount_minor']) }}</small>
                                @endif
                            </td>
                            <td role="cell"><span class="fs-record-label" aria-hidden="true">Status</span>{{ Str::headline($order->status) }}</td>
                            <td role="cell" class="fs-record-wide">
                                <span class="fs-record-label" aria-hidden="true">Activity</span>
                                @foreach($order->events as $event)
                                    <div>{{ Str::headline($event->type) }} · {{ $event->provider }}<small>{{ $event->created_at->format('d M Y H:i') }} @if($event->actor_id) · User #{{ $event->actor_id }} @endif</small>@if($event->note)<small>{{ $event->note }}</small>@endif</div>
                                @endforeach
                            </td>
                            <td role="cell" class="fs-record-action">
                                @if($canUpdate && $order->payment_provider === null && $order->status === 'pending')
                                    <form method="POST" action="{{ route('backend.commerce.orders.confirm', $order->public_id) }}">@csrf<button class="fs-button fs-button-outline" type="submit">Confirm sandbox payment</button></form>
                                @elseif($canUpdate && $order->status === 'paid' && $order->events->contains('provider', 'sandbox'))
                                    <form method="POST" action="{{ route('backend.commerce.orders.refund', $order->public_id) }}" class="space-y-2">
                                        @csrf
                                        <label>Reason<input type="text" name="reason" required maxlength="500" class="mt-1 block w-full rounded border px-2 py-1"></label>
                                        <button class="fs-button fs-button-outline" type="submit">Record sandbox refund</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr role="row"><td role="cell" colspan="5">No orders found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $orders->links() }}
        </div>
    </section>
@endcomponent
