@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Course Q&A · Finance School')
    <section class="fs-workspace">
        <a class="fs-text-link" href="{{ route('backend.academy.courses.index') }}">Back to courses</a>
        <header class="fs-admin-heading">
            <div>
                <h1>Course Q&amp;A</h1>
                @if ($course)<p>{{ $course->latestVersion?->title ?? $course->slug }}</p>@endif
            </div>
            @if ($course)<a class="fs-button fs-button-outline" href="{{ route('backend.academy.course-qa.index') }}">View all course questions</a>@endif
        </header>
        <section class="fs-panel overflow-hidden">
            <form action="{{ route('backend.academy.course-qa.index') }}" method="GET" class="fs-refine">
                @if ($course)<input type="hidden" name="course" value="{{ $course->public_id }}">@endif
                <div>
                    <label for="question-status" class="block text-sm font-medium">Status</label>
                    <select id="question-status" name="status" class="fs-select mt-1">
                        <option value="">All statuses</option>
                        @foreach (\SynApps\Modules\Academy\Models\LessonQuestion::STATUS_LABELS as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="fs-button fs-button-outline" type="submit">Filter</button>
            </form>
            <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Course questions">
                <table class="fs-table fs-record-table" role="table">
                    <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Question</th><th scope="col" role="columnheader">Course and lesson</th><th scope="col" role="columnheader">Student</th><th scope="col" role="columnheader">Status</th><th scope="col" role="columnheader">Updated at</th></tr></thead>
                    <tbody role="rowgroup">
                    @forelse ($questions as $question)
                        <tr role="row">
                            <th scope="row" role="rowheader"><a class="fs-text-link break-words" href="{{ route('backend.academy.course-qa.show', $question->public_id) }}">{{ Str::limit($question->body, 100) }}</a></th>
                            <td role="cell"><span class="fs-record-label" aria-hidden="true">Course and lesson</span>{{ $question->enrollment->version->title }}<small>{{ $question->lesson->title }} · Version {{ $question->enrollment->version->version }}</small></td>
                            <td role="cell"><span class="fs-record-label" aria-hidden="true">Student</span>{{ $question->enrollment->user?->name ?? 'Former student' }}</td>
                            <td role="cell"><span class="fs-record-label" aria-hidden="true">Status</span>{{ $question->statusLabel() }}<small>{{ $question->shared_at ? 'Shared with class' : 'Private' }}</small></td>
                            <td role="cell"><span class="fs-record-label" aria-hidden="true">Updated</span>{{ $question->updated_at->format('d M Y H:i T') }}</td>
                        </tr>
                    @empty
                        <tr role="row"><td role="cell" colspan="5">No questions found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($questions->hasPages())<div class="p-4">{{ $questions->links() }}</div>@endif
        </section>
    </section>
@endcomponent
