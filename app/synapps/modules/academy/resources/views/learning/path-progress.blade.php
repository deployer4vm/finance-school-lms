<div class="fs-path-progress">
    <div><span>{{ $summary['completed'] }} / {{ $summary['total'] }} required courses</span><strong>{{ $summary['percent'] }}%</strong></div>
    <progress class="fs-progress" value="{{ $summary['percent'] }}" max="100" aria-label="Required course progress">{{ $summary['percent'] }}%</progress>
</div>
