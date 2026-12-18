<article class="fs-course-card">
    <div class="fs-course-card-heading">
        <span class="fs-course-mark fs-course-mark-{{ $variant }}" aria-hidden="true">
            <i class="ph {{ ['ph-wallet', 'ph-chart-line-up', 'ph-piggy-bank'][$variant] }}"></i>
        </span>
        <h3><a href="{{ route('academy.courses.show', $course->slug) }}" wire:navigate>{{ $course->publishedVersion->title }}</a></h3>
    </div>
    <div class="fs-course-copy">
        @if ($course->publishedVersion->category || $course->publishedVersion->difficulty || $course->publishedVersion->estimated_minutes)
            <div class="fs-course-card-meta">@include('academy::catalog.catalog-meta', ['version' => $course->publishedVersion])</div>
        @endif
        @if ($course->reviews_count ?? 0)
            <p class="fs-course-card-rating">
                <i class="ph ph-star" aria-hidden="true"></i>
                <span>{{ number_format((float) $course->reviews_avg_rating, 1) }} out of 5 · {{ $course->reviews_count }} {{ Str::plural('rating', $course->reviews_count) }}</span>
            </p>
        @endif
        @if (filled($course->publishedVersion->overview))
            <p class="fs-course-excerpt">{{ $course->publishedVersion->overview }}</p>
        @endif
    </div>
    <span class="fs-text-link fs-course-card-action" aria-hidden="true">View course <i class="ph ph-arrow-right"></i></span>
</article>
