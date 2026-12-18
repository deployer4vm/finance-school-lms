@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'My Learning · Finance School')
    <section class="fs-page fs-learning-library">
        <header class="fs-page-heading">
            <div class="flex items-center justify-between gap-3">
                <h1>My Learning</h1>
                <livewire:synotif::bell />
                <x-synapse::notification-panel />
            </div>
            <p>Lanjutkan materi dari versi kelas yang kamu ikuti.</p>
            <nav class="fs-library-nav" aria-label="My learning navigation">
                <a class="fs-text-link" href="{{ route('academy.paths.mine') }}">My Learning Paths</a>
                <a class="fs-text-link" href="{{ route('academy.certificates.index') }}">My Certificates</a>
                <a class="fs-text-link" href="{{ route('academy.bookmarks.index') }}">Saved Courses</a>
                <a class="fs-text-link" href="{{ route('academy.resources.my-ebooks') }}">My E-books</a>
                <details class="fs-library-tools">
                    <summary>More <i class="ph ph-caret-down" aria-hidden="true"></i></summary>
                    <ul>
                        <li><a href="{{ route('academy.notifications.index') }}">Notifications</a></li>
                        <li><a href="{{ route('academy.achievements.show') }}">Achievements</a></li>
                        <li><a href="{{ route('academy.sponsorship.mine') }}">Sponsored Access</a></li>
                        <li><a href="{{ route('academy.institutions.index') }}">My Institutions</a></li>
                    </ul>
                </details>
            </nav>
        </header>
        <div class="fs-section-heading">
            <h2>My Courses</h2>
            @if ($enrollments->isNotEmpty())
                <a class="fs-text-link" href="{{ route('academy.courses.index') }}">Explore Courses <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
            @endif
        </div>
        <div class="fs-course-grid">
            @forelse ($enrollments as $enrollment)
                @php($progress = $summaries[$enrollment->id])
                <article class="fs-panel fs-path-card fs-learning-card">
                    <h3>{{ $enrollment->version->title }}</h3>
                    <div class="fs-path-progress">
                        <div>
                            <p>{{ $progress['completed'] }} of {{ $progress['total'] }} required lessons completed</p>
                            <strong>{{ $progress['percent'] }}%</strong>
                        </div>
                        <progress class="fs-progress" value="{{ $progress['percent'] }}" max="100" aria-label="Progress for {{ $enrollment->version->title }}">{{ $progress['percent'] }}%</progress>
                    </div>
                    @if ($available[$enrollment->id])
                        <a class="fs-button {{ $enrollment->status === 'completed' ? 'fs-button-outline' : 'fs-button-primary' }}" href="{{ route('academy.learning.player', $enrollment->id) }}">{{ $enrollment->status === 'completed' ? 'View course materials' : 'Resume learning' }} <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
                    @else
                        <p>Course access inactive. Your progress is saved.</p>
                    @endif
                    @if ($awaitingReview[$enrollment->id])
                        <a class="fs-text-link" href="{{ route('academy.course-reviews.show', $enrollment->id) }}">Submit course review to finish</a>
                    @elseif ($enrollment->status === 'completed' && $enrollment->completed_at)
                        <a class="fs-text-link" href="{{ route('academy.course-reviews.show', $enrollment->id) }}">Review course</a>
                    @endif
                </article>
            @empty
                <div class="fs-empty">
                    <h3>No courses started</h3>
                    <p>Buka salah satu kelas yang tersedia di akunmu untuk mulai belajar.</p>
                    <a class="fs-button fs-button-primary" href="{{ route('academy.courses.index') }}">Explore Courses</a>
                </div>
            @endforelse
        </div>
        <div class="fs-pagination">{{ $enrollments->links() }}</div>
    </section>
@endcomponent
