@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Student Feedback · Finance School')
    <section class="fs-workspace">
        <a class="fs-text-link" href="{{ route('backend.academy.courses.curriculum', $course->public_id) }}">Back to curriculum</a>
        <header class="fs-admin-heading">
            <div><h1>Student Feedback</h1><p>{{ $course->latestVersion?->title ?? $course->slug }}</p></div>
        </header>

        <section class="fs-panel fs-editor-panel space-y-3" aria-labelledby="rating-summary">
            <h2 id="rating-summary" class="text-lg font-semibold">Rating summary</h2>
            @if ($total)
                <p>{{ number_format($average, 1) }} out of 5 · {{ $total }} {{ Str::plural('rating', $total) }}</p>
                <ul class="flex flex-wrap gap-x-6 gap-y-2">
                    @for ($stars = 5; $stars >= 1; $stars--)
                        <li><strong>{{ $stars }} {{ Str::plural('star', $stars) }}</strong> · {{ $counts[$stars] ?? 0 }}</li>
                    @endfor
                </ul>
            @else
                <p>No ratings yet.</p>
            @endif
        </section>

        <section class="fs-panel fs-editor-panel space-y-4" aria-labelledby="course-feedback-list">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <h2 id="course-feedback-list" class="text-lg font-semibold">Reviews</h2>
                <form method="GET" action="{{ route('backend.academy.courses.feedback', $course->public_id) }}" class="fs-refine">
                    <label for="feedback-rating">Rating
                        <select id="feedback-rating" name="rating" class="fs-select mt-1 block">
                            <option value="">All ratings</option>
                            @for ($stars = 5; $stars >= 1; $stars--)
                                <option value="{{ $stars }}" @selected((int) $rating === $stars)>{{ $stars }} {{ Str::plural('star', $stars) }}</option>
                            @endfor
                        </select>
                    </label>
                    <button class="fs-button fs-button-outline" type="submit">Apply filter</button>
                    @if ($rating)<a class="fs-text-link" href="{{ route('backend.academy.courses.feedback', $course->public_id) }}">Reset</a>@endif
                </form>
            </header>
            <ul class="divide-y divide-slate-200">
                @forelse ($reviews as $review)
                    <li class="space-y-1 py-3">
                        <p class="font-semibold">{{ $review->rating }} out of 5 <span class="font-normal text-sm">· {{ $review->updated_at?->format('d M Y') }}</span></p>
                        @if (filled($review->comment))
                            <p class="whitespace-pre-line break-words">{{ $review->comment }}</p>
                            <p class="text-sm">{{ $review->share_comment ? 'Public comment' : 'Course team only' }}</p>
                        @endif
                    </li>
                @empty
                    <li class="py-3">{{ $rating ? 'No reviews match this rating.' : 'No reviews yet.' }}</li>
                @endforelse
            </ul>
            @if ($reviews->hasPages()){{ $reviews->links() }}@endif
        </section>
    </section>
@endcomponent
