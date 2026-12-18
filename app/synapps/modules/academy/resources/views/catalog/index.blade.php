@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Courses · Finance School')
    <section class="fs-section fs-page fs-catalog-page">
        <header class="fs-page-heading">
            <h1>Course catalog</h1>
            <p>Pilih kelas sesuai tujuanmu. Lihat silabus dan baca materi yang tersedia di Preview sebelum mulai belajar.</p>
        </header>
        <form class="fs-filter" method="GET" action="{{ route('academy.courses.index') }}" role="search" aria-label="Search courses">
            <div class="fs-catalog-field fs-catalog-query">
                <label for="catalog-search">Search courses</label>
                <div class="fs-search">
                    <span class="ph ph-magnifying-glass" aria-hidden="true"></span>
                    <input id="catalog-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Enter a course title">
                </div>
            </div>
            @include('academy::catalog.filters')
            <div class="fs-catalog-actions">
                <button class="fs-button fs-button-primary" type="submit">Search</button>
                @if ($filters !== [])
                    <a class="fs-text-link" href="{{ route('academy.courses.index') }}">Clear filters</a>
                @endif
            </div>
        </form>
        <h2 class="fs-result-count">{{ $courses->total() }} {{ Str::plural('course', $courses->total()) }}</h2>
        <div class="fs-course-grid">
            @forelse ($courses as $course)
                @include('academy::catalog.course-card', ['variant' => $loop->index % 3])
            @empty
                <div class="fs-empty"><h2>{{ $filters !== [] ? 'No matching courses' : 'No courses yet' }}</h2><p>{{ $filters !== [] ? 'Coba nama kelas lain atau hapus pencarian.' : 'Kelas yang sudah siap dipublikasikan akan muncul di sini.' }}</p></div>
            @endforelse
        </div>
        <div class="fs-pagination">{{ $courses->links() }}</div>
    </section>
@endcomponent
