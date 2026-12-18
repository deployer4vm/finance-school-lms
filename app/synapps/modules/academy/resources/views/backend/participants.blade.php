@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Participants · Finance School')
    @php
        $query = ['publicId' => $course->public_id, ...$filters];
        $formatScore = \SynApps\Modules\Academy\Services\CourseParticipantReport::percentage(...);
        $assignmentLabels = \SynApps\Modules\Academy\Services\CourseParticipantReport::ASSIGNMENT_STATUS_LABELS;
    @endphp
    <section class="fs-workspace">
        <a class="fs-text-link" href="{{ route('backend.academy.courses.curriculum', $course->public_id) }}">Back to curriculum</a>
        <header class="fs-admin-heading">
            <div><h1>Participants</h1><p>{{ $course->latestVersion?->title ?? $course->slug }}</p></div>
            @if ($enrollments->total())
                <a class="fs-button fs-button-outline" href="{{ route('backend.academy.courses.participants.export', $query) }}">
                    <i class="ph ph-download-simple" aria-hidden="true"></i> Export CSV
                </a>
            @endif
        </header>

        <section class="fs-panel">
            <form class="fs-refine" method="GET" action="{{ route('backend.academy.courses.participants.index', $course->public_id) }}">
                <label class="block flex-1">Student name
                    <input name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="fs-select mt-1 block w-full">
                </label>
                <label class="block">Status
                    <select name="status" class="fs-select mt-1 block">
                        <option value="">All statuses</option>
                        @foreach ($labels as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">Course version
                    <select name="version" class="fs-select mt-1 block">
                        <option value="">All versions</option>
                        @foreach ($versions as $version)
                            <option value="{{ $version->id }}" @selected((int) ($filters['version'] ?? 0) === $version->id)>Version {{ $version->version }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">Enrolled from
                    <input name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="fs-select mt-1 block">
                </label>
                <label class="block">Enrolled through
                    <input name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="fs-select mt-1 block">
                </label>
                <button type="submit" class="fs-button fs-button-outline">Apply filters</button>
                @if ($filters !== [])<a class="fs-text-link self-center" href="{{ route('backend.academy.courses.participants.index', $course->public_id) }}">Reset</a>@endif
            </form>

            <p class="px-4 pb-3 text-sm">{{ $enrollments->total() }} {{ Str::plural('enrollment', $enrollments->total()) }} · {{ $counts['completed'] ?? 0 }} completed</p>

            @if ($enrollments->isEmpty())
                <div class="fs-table-empty"><p>{{ $filters !== [] ? 'No participants match these filters.' : 'No enrollments yet.' }}</p></div>
            @else
                <div class="fs-table-scroll" tabindex="0" role="region" aria-label="Participant results">
                    <table class="fs-table fs-record-table" role="table">
                        <thead role="rowgroup">
                            <tr role="row">
                                <th scope="col" role="columnheader">Student</th><th scope="col" role="columnheader">Status</th><th scope="col" role="columnheader">Required progress</th>
                                <th scope="col" role="columnheader">Pretest</th><th scope="col" role="columnheader">Final Assessment</th><th scope="col" role="columnheader">Score change</th>
                                <th scope="col" role="columnheader">Practical Assignment</th><th scope="col" role="columnheader">Certificate</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($enrollments as $row)
                                <tr role="row">
                                    <th scope="row" role="rowheader">
                                        {{ $row->user?->name ?? 'Student' }}
                                        <small>Version {{ $row->version->version }} · {{ $row->created_at?->format('d M Y') }}</small>
                                    </th>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Status</span>
                                        <span class="fs-status">{{ $labels[$row->status] }}</span>
                                        @if ($row->completed_at)<small>{{ $row->completed_at->format('d M Y') }}</small>@endif
                                    </td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Required progress</span>
                                        {{ $row->completed_lessons }} / {{ $row->required_lessons }} lessons
                                        @if ($row->required_quizzes)<small>{{ $row->passed_quizzes }} / {{ $row->required_quizzes }} quizzes</small>@endif
                                    </td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Pretest</span>{{ $row->pretest_score === null ? '—' : $formatScore($row->pretest_score).'%' }}</td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Final Assessment</span>{{ $row->final_score === null ? '—' : $formatScore($row->final_score).'%' }}</td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Score change</span>{{ $row->pretest_score === null || $row->final_score === null ? '—' : $formatScore($row->final_score - $row->pretest_score).' pp' }}</td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Practical Assignment</span>
                                        {{ $assignmentLabels[$row->assignment_status] ?? '—' }}
                                        @if ($row->assignment_score !== null)<small>{{ $row->assignment_score }} / 100</small>@endif
                                    </td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Certificate</span>{{ $row->certificate_status ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        {{ $enrollments->links() }}
    </section>
@endcomponent
