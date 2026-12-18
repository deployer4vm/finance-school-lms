@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Saved Courses · Finance School')
    <section class="fs-page fs-section space-y-4">
        <header class="fs-page-heading"><h1>Saved Courses</h1><p>Temukan kembali kursus yang kamu simpan.</p></header>
        <div class="fs-course-grid">
            @forelse($courses as $course)
                @include('academy::catalog.course-card', ['variant' => $loop->index % 3])
            @empty
                <div class="fs-empty"><h2>No saved courses</h2><a class="fs-text-link" href="{{ route('academy.courses.index') }}">Explore Courses</a></div>
            @endforelse
        </div>
        {{ $courses->links() }}
    </section>
@endcomponent
