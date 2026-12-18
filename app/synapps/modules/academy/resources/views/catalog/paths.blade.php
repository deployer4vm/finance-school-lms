@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Learning Paths · Finance School')
    <section class="fs-page fs-section fs-catalog-page fs-path-catalog">
        <header class="fs-page-heading">
            <div>
                <h1>Learning Paths</h1>
                <p>Ikuti urutan kelas yang disusun untuk membantu kamu mencapai tujuan belajar tertentu.</p>
            </div>
            @auth
                <a class="fs-button fs-button-outline" href="{{ route('academy.paths.mine') }}">My Learning Paths <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
            @endauth
        </header>
        <form class="fs-filter" action="{{ route('academy.paths.index') }}" role="search" aria-label="Search learning paths">
            <div class="fs-catalog-field fs-catalog-query">
                <label for="path-search">Search learning paths</label>
                <div class="fs-search">
                    <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                    <input id="path-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Search by title">
                </div>
            </div>
            @include('academy::catalog.filters')
            <div class="fs-catalog-actions">
                <button class="fs-button fs-button-primary" type="submit">Search</button>
            </div>
        </form>
        <div class="fs-path-results">
            <p>{{ $paths->total() }} {{ Str::plural('learning path', $paths->total()) }}</p>
            @if ($filters !== [])
                <a class="fs-text-link" href="{{ route('academy.paths.index') }}">Clear filters</a>
            @endif
        </div>
        <div class="fs-path-list">
            @forelse ($paths as $path)
                @php($version = $path->publishedVersion)
                @php($courseCount = $version->publicCourses->count())
                <article class="fs-panel fs-path-summary">
                    <div class="fs-path-summary-copy">
                        <h2>{{ $version->title }}</h2>
                        @if ($version->category || $version->difficulty || $version->estimated_minutes)
                            <div class="fs-path-summary-meta">@include('academy::catalog.catalog-meta', ['version' => $version])</div>
                        @endif
                        @if (filled($version->overview))
                            <p class="fs-path-overview">{{ $version->overview }}</p>
                        @endif
                    </div>
                    @if ($courseCount > 0)
                        <div class="fs-path-sequence">
                            <h3>Course sequence <span>{{ $courseCount }} {{ Str::plural('course', $courseCount) }}</span></h3>
                            <ol>
                                @foreach ($version->publicCourses->take(3) as $course)
                                    <li>{{ $course->title }}</li>
                                @endforeach
                            </ol>
                            @if ($courseCount > 3)
                                <p>+ {{ $courseCount - 3 }} more</p>
                            @endif
                        </div>
                    @endif
                    <a class="fs-button fs-button-primary fs-path-summary-link" href="{{ route('academy.paths.show', $path->slug) }}" aria-label="View path: {{ $version->title }}">View path <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
                </article>
            @empty
                <div class="fs-empty">
                    <h2>{{ $filters !== [] ? 'No matching paths' : 'No learning paths yet' }}</h2>
                    <p>{{ $filters !== [] ? 'Coba kata pencarian lain atau hapus filter yang aktif.' : 'Kamu bisa melihat kelas yang sudah tersedia di katalog.' }}</p>
                    @if ($filters === [])<a class="fs-text-link" href="{{ route('academy.courses.index') }}">Explore Courses <i class="ph ph-arrow-right" aria-hidden="true"></i></a>@endif
                </div>
            @endforelse
        </div>
        <div class="fs-pagination">{{ $paths->links() }}</div>
    </section>
@endcomponent
