@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Dashboard · Finance School')
    @php($user = auth()->user())

    <section class="fs-workspace fs-dashboard">
        <header class="fs-dashboard-hero">
            <div>
                <h1>Dashboard</h1>
                @if ($user->can('academy.courses.read'))
                    <p>Pantau kelas dari draft hingga publikasi.</p>
                @endif
            </div>
            @if ($user->can('academy.courses.read') || $user->can('academy.courses.create'))
                <div class="fs-dashboard-actions">
                    @if ($user->can('academy.courses.read'))
                        <a class="fs-button fs-dashboard-hero-secondary" href="{{ route('backend.academy.courses.index') }}">View courses</a>
                    @endif
                    @if ($user->can('academy.courses.create'))
                        <a class="fs-button fs-dashboard-hero-primary" href="{{ route('backend.academy.courses.create') }}">
                            <i class="ph ph-plus" aria-hidden="true"></i> New course
                        </a>
                    @endif
                </div>
            @endif
        </header>

        @if ($user->can('academy.courses.read'))
            <dl class="fs-metrics" aria-label="Course overview">
                <div class="fs-panel fs-metric">
                    <dt><i class="ph ph-pencil-simple" aria-hidden="true"></i> Draft</dt>
                    <dd>{{ number_format($counts['draft'] ?? 0) }}</dd>
                </div>
                @if ($user->can('academy.review.read'))
                    <div class="fs-panel fs-metric fs-metric-review">
                        <dt><i class="ph ph-clipboard-text" aria-hidden="true"></i> In review</dt>
                        <dd>{{ number_format($queueTotal) }}</dd>
                    </div>
                @endif
                <div class="fs-panel fs-metric">
                    <dt><i class="ph ph-check-circle" aria-hidden="true"></i> Published</dt>
                    <dd>{{ number_format($counts['published'] ?? 0) }}</dd>
                </div>
            </dl>

            <div class="fs-dashboard-grid">
                @if ($user->can('academy.review.read'))
                    <section class="fs-panel" aria-labelledby="dashboard-review-heading">
                        <header class="fs-admin-panel-heading">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 id="dashboard-review-heading">Review Queue</h2>
                                @if ($queueTotal > 0)
                                    <span class="fs-dashboard-count">{{ number_format($queueTotal) }}</span>
                                @endif
                            </div>
                            <a class="fs-text-link fs-dashboard-all" href="{{ route('backend.academy.review.index') }}">
                                View queue <i class="ph ph-arrow-right" aria-hidden="true"></i>
                            </a>
                        </header>
                        @if ($queue->isNotEmpty())
                            <ul class="fs-dashboard-queue">
                                @foreach ($queue as $course)
                                    @php($version = $course->latestVersion)
                                    <li>
                                        <a href="{{ route('backend.academy.review.index', ['course' => $course->public_id]) }}">
                                            <span class="fs-dashboard-icon"><i class="ph ph-book-open" aria-hidden="true"></i></span>
                                            <span class="fs-dashboard-row-text">
                                                <strong>{{ $version->title }}</strong>
                                                <span>
                                                    Version {{ $version->version }}
                                                    @if ($version->submitted_at)
                                                        · Diajukan <time datetime="{{ $version->submitted_at->toIso8601String() }}">{{ $version->submitted_at->format('d M') }}</time>
                                                    @endif
                                                </span>
                                            </span>
                                            <i class="ph ph-caret-right fs-dashboard-row-arrow" aria-hidden="true"></i>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($queueTotal > $queue->count())
                                <footer class="fs-dashboard-panel-note">Menampilkan {{ $queue->count() }} dari {{ number_format($queueTotal) }} kelas.</footer>
                            @endif
                        @else
                            <p class="fs-dashboard-panel-note">Belum ada kelas yang menunggu review.</p>
                        @endif
                    </section>
                @endif

                <section class="fs-panel" aria-labelledby="dashboard-activity-heading">
                    <header class="fs-admin-panel-heading"><h2 id="dashboard-activity-heading">Recent activity</h2></header>
                    <ol class="fs-activity">
                        @forelse ($recent as $event)
                            @php($activityIcon = match ($event->action) {
                                'create_revision' => 'ph-pencil-simple',
                                'submit' => 'ph-paper-plane-tilt',
                                'publish' => 'ph-check-circle',
                                'approve' => 'ph-check',
                                'request_changes' => 'ph-chat-text',
                                default => 'ph-clock-counter-clockwise',
                            })
                            @php($occurredAt = \Illuminate\Support\Carbon::parse($event->created_at))
                            <li>
                                <span class="fs-dashboard-icon"><i class="ph {{ $activityIcon }}" aria-hidden="true"></i></span>
                                <div class="fs-dashboard-row-text">
                                    <strong>{{ \SynApps\Modules\Academy\Models\CourseVersion::WORKFLOW_ACTIONS[$event->action] ?? Str::headline($event->action) }}</strong>
                                    <span>{{ $event->title }} · v{{ $event->version }}</span>
                                    <time datetime="{{ $occurredAt->toIso8601String() }}">{{ $occurredAt->format('d M Y · H:i') }}</time>
                                </div>
                            </li>
                        @empty
                            <li class="fs-dashboard-panel-note">Belum ada aktivitas editorial.</li>
                        @endforelse
                    </ol>
                </section>
            </div>
        @endif
    </section>
@endcomponent
