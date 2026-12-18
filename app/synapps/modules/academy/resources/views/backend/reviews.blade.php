@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Review Queue · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div><h1>Review Queue</h1><p>Periksa versi kelas sebelum menyetujui publikasi.</p></div>
            @if (\SynApps\Modules\Academy\Services\CourseEditorialAccess::isAdministrator(auth()->user()))
                <a class="fs-button fs-button-outline" href="{{ route('backend.academy.paths.index', ['status' => 'in_review']) }}">Review learning paths</a>
            @endif
        </header>
        @if (session('status'))<p role="status" class="rounded-lg bg-green-50 p-4 text-green-800">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <ul role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif

        <div class="fs-reviews-grid">
            <section class="fs-panel fs-reviews-list" aria-labelledby="pending-reviews">
                <header class="fs-admin-panel-heading">
                    <h2 id="pending-reviews">Pending reviews</h2><span class="fs-status fs-status-in_review">{{ $queue->total() }}</span>
                </header>
                @if ($queue->isEmpty())
                    <div class="fs-table-empty"><h3>No pending reviews</h3><p>Kelas yang diajukan untuk review akan tampil di sini sesuai aksesmu.</p></div>
                @else
                    <ul>
                        @foreach ($queue as $course)
                            <li>
                                <a href="{{ route('backend.academy.review.index', ['course' => $course->public_id, 'page' => $queue->currentPage()]) }}" @if ($course->is($selected)) aria-current="true" @endif>
                                    <span><strong>{{ $course->latestVersion->title }}</strong><small>Version {{ $course->latestVersion->version }} @if($course->latestVersion->submitted_at) · {{ $course->latestVersion->submitted_at->format('d M Y') }} @endif</small></span>
                                    <i class="ph ph-caret-right" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                {{ $queue->links() }}
            </section>

            @if ($version)
                <section class="fs-panel fs-editor-panel fs-review-detail" aria-labelledby="review-course">
                    <header>
                        <div><h2 id="review-course">{{ $version->title }}</h2><p>Version {{ $version->version }} · {{ $selected->reviewers->pluck('name')->join(', ') ?: 'Unassigned' }}</p></div>
                        @include('academy::backend.status', ['status' => $version->workflow_status])
                    </header>
                    <div class="fs-review-checks">
                        <h3>Review checklist</h3>
                        <dl>
                            <div><dt><i class="ph ph-list-bullets" aria-hidden="true"></i> Syllabus</dt><dd>{{ $version->modules->count() }} {{ Str::plural('module', $version->modules->count()) }}, {{ $lessonCount }} {{ Str::plural('lesson', $lessonCount) }}</dd></div>
                            <div><dt><i class="ph ph-paperclip" aria-hidden="true"></i> Private assets</dt><dd>{{ $assetCount }} {{ Str::plural('attachment', $assetCount) }}</dd></div>
                            <div><dt><i class="ph ph-exam" aria-hidden="true"></i> Assessment</dt><dd>{{ $version->assessment ? $version->assessment->questions_count.' '.Str::plural('question', $version->assessment->questions_count).' · '.$version->assessment->passing_percentage.'% passing score' : 'Not configured' }}</dd></div>
                        </dl>
                    </div>
                    <a class="fs-text-link" href="{{ route('backend.academy.courses.curriculum', $selected->public_id) }}">Open curriculum <i class="ph ph-arrow-up-right" aria-hidden="true"></i></a>
                    @if ($canReview)
                        @include('academy::backend.review-form', ['course' => $selected, 'fromQueue' => true])
                    @endif
                </section>
            @endif
        </div>
    </section>
@endcomponent
