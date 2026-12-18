@if (filled($html))
    <div class="fs-formatted">{!! $html !!}</div>
@else
    <div class="fs-reading whitespace-pre-wrap">{{ $text }}</div>
@endif
