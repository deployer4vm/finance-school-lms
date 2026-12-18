@if (filled($enrollmentIssue ?? null))
    <p>{{ $enrollmentIssue }}</p>
@elseif ($priceMinor !== null)
    <p class="fs-access-price">{{ $priceMinor === 0 ? 'Free' : \SynApps\Modules\Commerce\Services\CurrencyAmount::idr($priceMinor) }}</p>
    @auth
        @if ($priceMinor === 0)
            <form method="POST" action="{{ route('commerce.checkout.store', [$type, $slug]) }}">
                @csrf
                <button type="submit" class="fs-button fs-button-outline">Get free access</button>
            </form>
        @else
            <a class="fs-button fs-button-outline" href="{{ route('commerce.checkout.preview', [$type, $slug]) }}">Review checkout</a>
        @endif
    @endauth
@endif
