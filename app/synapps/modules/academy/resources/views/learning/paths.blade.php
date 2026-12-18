@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'My Learning Paths · Finance School')
    <section class="fs-page">
        <header class="fs-page-heading">
            <h1>My Learning Paths</h1>
            <p>Lanjutkan kelas dalam jalurmu dan lihat progress semua kelas wajib.</p>
            <div class="fs-actions mt-4">
                <a class="fs-button fs-button-primary" href="{{ route('academy.paths.index') }}">Explore Learning Paths</a>
                <a class="fs-button fs-button-outline" href="{{ route('academy.learning.index') }}">My Learning</a>
            </div>
        </header>
        <div class="fs-course-grid">
            @forelse ($enrollments as $enrollment)
                <article class="fs-panel fs-path-card">
                    <h2>{{ $enrollment->version->title }}</h2>
                    <p>Version {{ $enrollment->version->version }} @if ($enrollment->path->status === 'archived') <span aria-hidden="true">·</span> Archived @endif</p>
                    @include('academy::learning.path-progress', ['summary' => $progress[$enrollment->id]])
                    <a class="fs-text-link" href="{{ route('academy.paths.track', $enrollment->path->public_id) }}" aria-label="View progress: {{ $enrollment->version->title }}">View progress <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
                </article>
            @empty
                <div class="fs-empty"><h2>No learning paths started</h2><p>Buka katalog Learning Paths untuk memilih jalur yang sesuai dengan tujuanmu.</p></div>
            @endforelse
        </div>
        <div class="fs-pagination">{{ $enrollments->links() }}</div>
    </section>
@endcomponent
