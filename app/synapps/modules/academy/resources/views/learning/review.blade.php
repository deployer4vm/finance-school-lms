@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Review Course · Finance School')
    <section class="fs-page">
        <a class="fs-text-link" href="{{ route('academy.learning.index') }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> My Learning</a>
        <header class="fs-detail-heading">
            <h1>Review course</h1>
            <p>{{ $enrollment->version->title }}</p>
            @if ($awaitsReview)
                <p>Submit a rating to complete the course. Any rating counts.</p>
            @elseif (session('status') && $enrollment->version->requiresCourseReview())
                <a class="fs-text-link" href="{{ route('academy.learning.player', $enrollment->id) }}">View course completion</a>
            @endif
        </header>
        @include('theme::partials.form-feedback')
        <form class="fs-panel fs-access-copy mt-6 max-w-xl" method="POST" action="{{ route('academy.course-reviews.save', $enrollment->id) }}">
            @csrf
            @method('PUT')
            <label for="rating">Rating</label>
            <select id="rating" name="rating" class="form-input" required>
                <option value="">Select a rating</option>
                @for ($rating = 5; $rating >= 1; $rating--)
                    <option value="{{ $rating }}" @selected((int) old('rating', $review?->rating) === $rating)>{{ $rating }} out of 5</option>
                @endfor
            </select>
            <label for="comment">Comment <span>(optional)</span></label>
            <textarea id="comment" name="comment" class="form-input" rows="5" maxlength="2000" aria-describedby="review-visibility">{{ old('comment', $review?->comment) }}</textarea>
            <p id="review-visibility">The catalog shows your rating anonymously. Your comment is shared with the course team.</p>
            <label>
                <input type="checkbox" name="share_comment" value="1" @checked(old('rating') !== null ? old('share_comment') : $review?->share_comment)>
                Also share my comment anonymously in the catalog
            </label>
            <div class="fs-actions">
                <button class="fs-button fs-button-primary" type="submit">Save review</button>
            </div>
        </form>
    </section>
@endcomponent
