@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Sponsored Access · Finance School')
    <section class="fs-page fs-section space-y-4">
        <a class="fs-text-link" href="{{ route('academy.learning.index') }}">My Learning</a>
        <header class="fs-page-heading"><h1>Sponsored Access</h1><p>Lihat akses Course yang diberikan melalui program sponsor.</p></header>
        <div class="fs-course-grid">
            @forelse($awards as $award)
                @php($status = $award->revoked_at ? 'Revoked' : ($award->ends_at?->lte(now()) ? 'Expired' : 'Active'))
                <article class="fs-panel fs-path-card space-y-2">
                    <h2>{{ $award->program->title }}</h2>
                    <p>{{ $award->program->course->publishedVersion?->title ?? 'Course unavailable' }}</p>
                    <p>{{ $status }} · Awarded {{ $award->awarded_at->setTimezone('Asia/Jakarta')->format('d M Y') }}</p>
                    @if($award->ends_at)<p>Ends {{ $award->ends_at->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>@endif
                    @if($status === 'Active' && $award->program->course->status === 'published' && $award->program->course->publishedVersion)
                        <a class="fs-text-link" href="{{ route('academy.courses.show', $award->program->course->slug) }}">Open course</a>
                    @endif
                </article>
            @empty
                <div class="fs-empty"><h2>No sponsored access yet</h2></div>
            @endforelse
        </div>
        {{ $awards->links() }}
    </section>
@endcomponent
