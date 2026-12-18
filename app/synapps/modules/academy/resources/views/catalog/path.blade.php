@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', $version->title.' · Finance School')
    @php($tracking = $progress !== null)
    <article class="fs-page fs-course-detail">
        <a class="fs-text-link" href="{{ route($tracking ? 'academy.paths.mine' : 'academy.paths.index') }}">
            <i class="ph ph-arrow-left" aria-hidden="true"></i> {{ $tracking ? 'My Learning Paths' : 'Learning Paths' }}
        </a>
        <header class="fs-detail-heading">
            <h1>{{ $version->title }}</h1>
            @if (filled($version->overview))
                @include('academy::formatted-content', ['text' => $version->overview, 'html' => $version->overview_html])
            @endif
            <div class="fs-course-meta">
                @include('academy::catalog.catalog-meta', ['version' => $version])
                <span><i class="ph ph-books" aria-hidden="true"></i> {{ $courses->count() }} {{ Str::plural('course', $courses->count()) }}</span>
                @if ($tracking)<span>Version {{ $version->version }}</span>@endif
            </div>
        </header>
        <div class="fs-detail-grid fs-path-detail">
            <aside class="fs-panel fs-access" aria-labelledby="path-access-title">
                <div class="fs-access-copy">
                    @if ($tracking)
                        <h2 id="path-access-title">Path Progress</h2>
                        @include('academy::learning.path-progress', ['summary' => $progress])
                        @if ($progress['next'])
                            <form method="POST" action="{{ route('academy.paths.open', [$path->public_id, $progress['next']->id]) }}">
                                @csrf
                                <button type="submit" class="fs-button fs-button-primary">Continue learning <i class="ph ph-arrow-right" aria-hidden="true"></i></button>
                            </form>
                        @elseif ($progress['percent'] === 100)
                            <p>Semua kelas wajib sudah selesai. Kamu masih bisa membuka kelas yang tersedia.</p>
                        @else
                            <p>Belum ada kelas wajib yang bisa dilanjutkan dengan akses saat ini.</p>
                        @endif
                    @else
                        <h2 id="path-access-title">Path Access</h2>
                        @include('commerce::orders.action', ['type' => 'path', 'slug' => $path->slug])
                        @auth
                            @if ($enrolled)
                                <a class="fs-button fs-button-primary" href="{{ route('academy.paths.track', $path->public_id) }}">View progress <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
                            @elseif ($canEnroll)
                                <p>Mulai dengan kelas yang sudah bisa kamu akses dan lacak progress di satu tempat.</p>
                                <form method="POST" action="{{ route('academy.paths.enroll', $path->slug) }}">
                                    @csrf
                                    <button type="submit" class="fs-button fs-button-primary">Start learning path <i class="ph ph-arrow-right" aria-hidden="true"></i></button>
                                </form>
                            @else
                                <p>Kamu membutuhkan akses aktif ke setidaknya satu kelas untuk memulai jalur ini.</p>
                            @endif
                        @else
                            <p>Gunakan akunmu untuk memeriksa akses dan melihat progress belajar.</p>
                            <a class="fs-button fs-button-primary" href="{{ route('auth.login') }}">Sign in</a>
                        @endauth
                    @endif
                </div>
            </aside>
            <section class="fs-syllabus" aria-labelledby="path-curriculum">
                <h2 id="path-curriculum">Course sequence</h2>
                @if($version->ordered_progress)<p class="fs-syllabus-note">Complete earlier required courses to open the next step from this path.</p>@endif
                @if ($courses->isEmpty())
                    <div class="fs-empty"><p>Daftar kelas sedang disiapkan.</p></div>
                @else
                    <ol class="fs-path-steps">
                        @foreach ($courses as $course)
                            @php($state = $progress['courses'][$course->id] ?? null)
                            <li class="fs-panel">
                                <span class="fs-module-index" aria-hidden="true">{{ $loop->iteration }}</span>
                                <div class="fs-path-step-info">
                                    <h3>{{ $course->title }}</h3>
                                    <p>{{ $course->pivot->mandatory ? 'Required' : 'Optional' }} @if ($state) <span aria-hidden="true">·</span> {{ $state['status'] }} @endif</p>
                                </div>
                                @if ($state)
                                    @if ($state['available'])
                                        <form method="POST" action="{{ route('academy.paths.open', [$path->public_id, $course->id]) }}">
                                            @csrf
                                            <button type="submit" class="fs-button fs-button-outline" aria-label="Open course: {{ $course->title }}">Open course <i class="ph ph-arrow-right" aria-hidden="true"></i></button>
                                        </form>
                                    @endif
                                @else
                                    <a class="fs-text-link" href="{{ route('academy.courses.show', $course->course->slug) }}" aria-label="View course: {{ $course->title }}">View course <i class="ph ph-arrow-up-right" aria-hidden="true"></i></a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
                @include('academy::catalog.catalog-sections', ['version' => $version])
            </section>
        </div>
    </article>
@endcomponent
