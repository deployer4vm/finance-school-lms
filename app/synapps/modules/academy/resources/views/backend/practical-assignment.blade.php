@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Practical Assignment · Finance School')
    <section class="fs-workspace">
        <a class="fs-text-link" href="{{ route('backend.academy.courses.curriculum', $course->public_id) }}">Back to curriculum</a>
        <header class="fs-admin-heading"><div><h1>Practical Assignment</h1><p>{{ $version->title }} · Version {{ $version->version }}</p></div></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel">
            <form method="POST" action="{{ route('backend.academy.practical.save', $course->public_id) }}">
                @csrf @method('PUT')
                <input type="hidden" name="version_id" value="{{ $version->id }}">
                <fieldset @disabled(!$editable) class="space-y-3">
                    <label class="block">Assignment status<select name="enabled" class="mt-1 block rounded border px-2 py-1">
                        <option value="0">Disabled</option><option value="1" @selected((string) old('enabled', $assignment ? 1 : 0) === '1')>Enabled</option>
                    </select></label>
                    <label class="block">Title<input name="title" maxlength="255" class="mt-1 w-full rounded border px-3 py-2" value="{{ old('title', $assignment?->title) }}"></label>
                    @include('academy::backend.rich-text', ['id' => 'assignment-instructions', 'name' => 'instructions', 'label' => 'Instructions', 'value' => old('instructions', $assignment?->instructions), 'html' => old('instructions_html', $assignment?->instructions_html), 'limit' => 12000])
                    <label class="block"><input type="checkbox" name="required" value="1" @checked(old('required', $assignment?->required))> Required for completion</label>
                    <label class="block">Minimum score for approval (optional)
                        <input type="number" name="minimum_score" min="0" max="100" class="mt-1 block w-full max-w-48 rounded border px-3 py-2" value="{{ old('minimum_score', $assignment?->minimum_score) }}">
                    </label>
                    @if ($editable || $assignment?->rubric)
                        <details @if ($assignment?->rubric || $errors->has('rubric.*')) open @endif class="space-y-3">
                            <summary class="cursor-pointer font-semibold">Grading rubric (optional)</summary>
                            <p class="text-sm">Define up to {{ $criterionLimit }} criteria. The score is calculated from the points earned out of the points available.</p>
                            @php($criteria = (array) old('rubric', $assignment?->rubric ?? []))
                            @foreach ($editable ? range(0, $criterionLimit - 1) : array_keys($criteria) as $index)
                                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_9rem]">
                                    <label class="block">Criterion {{ $index + 1 }}
                                        <input name="rubric[{{ $index }}][label]" maxlength="140" class="mt-1 w-full rounded border px-3 py-2" value="{{ $criteria[$index]['label'] ?? '' }}">
                                    </label>
                                    <label class="block">Maximum points
                                        <input name="rubric[{{ $index }}][max_points]" type="number" min="1" max="100" class="mt-1 w-full rounded border px-3 py-2" value="{{ $criteria[$index]['max_points'] ?? '' }}">
                                    </label>
                                </div>
                            @endforeach
                        </details>
                    @endif
                    @if($editable)<button class="fs-button fs-button-primary" type="submit">Save assignment</button>@endif
                </fieldset>
            </form>
        </div>
        @if($submissions !== null)
            <section class="space-y-3">
                <header class="flex flex-wrap items-end justify-between gap-3">
                    <h2 class="text-lg font-semibold">Submissions</h2>
                    <form method="GET" action="{{ route('backend.academy.practical.show', $course->public_id) }}" class="fs-refine">
                        <label class="block">Status
                            <select name="status" class="fs-select mt-1 block">
                                <option value="">All statuses</option>
                                @foreach (['submitted' => 'Submitted', 'changes_requested' => 'Changes requested', 'approved' => 'Approved'] as $value => $label)
                                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="fs-button fs-button-outline">Apply filter</button>
                    </form>
                </header>
                @forelse($submissions as $submission)
                    @php($isReviewForm = (int) old('submission_id') === $submission->id)
                    <details @if ($isReviewForm) open @endif class="fs-panel fs-editor-panel space-y-3">
                        <summary class="cursor-pointer font-semibold">{{ $submission->enrollment->user?->name ?? 'Learner' }} · Version {{ $submission->enrollment->version->version }} · Revision {{ $submission->revision }} · {{ Str::headline($submission->status) }}</summary>
                        @if($submission->response)<p class="fs-reading">{{ $submission->response }}</p>@endif
                        @if($submission->file_path)<a class="fs-text-link" href="{{ route('backend.academy.practical.download', [$course->public_id, $submission->id]) }}">Download attachment</a>@endif
                        @include('academy::learning.practical-grade')
                        @if($submission->feedback)<p class="fs-reading">{{ $submission->feedback }}</p>@endif
                        @if($submission->status === 'submitted' && $submission->enrollment->user_id !== $actor->id)
                            <form action="{{ route('backend.academy.practical.review', [$course->public_id, $submission->id]) }}" method="POST" class="space-y-3">
                                @csrf
                                <input type="hidden" name="submission_id" value="{{ $submission->id }}">
                                @if ($submission->assignment->minimum_score !== null)
                                    <p class="text-sm">Minimum score for approval {{ $submission->assignment->minimum_score }} / 100.</p>
                                @endif
                                @if ($submission->assignment->rubric)
                                    <fieldset class="space-y-2">
                                        <legend class="font-semibold">Rubric points</legend>
                                        @foreach ($submission->assignment->rubric as $index => $criterion)
                                            <label class="block">{{ $criterion['label'] }} <span class="text-sm">(0–{{ $criterion['max_points'] }})</span>
                                                <input type="number" name="rubric_scores[{{ $index }}]" min="0" max="{{ $criterion['max_points'] }}" class="mt-1 block w-full max-w-40 rounded border px-3 py-2" value="{{ $isReviewForm ? old('rubric_scores.'.$index) : '' }}">
                                            </label>
                                        @endforeach
                                    </fieldset>
                                @else
                                    <label class="block">Score (0–100)
                                        <input type="number" name="score" min="0" max="100" class="mt-1 block w-full max-w-40 rounded border px-3 py-2" value="{{ $isReviewForm ? old('score') : '' }}">
                                    </label>
                                @endif
                                <label class="block">Feedback<textarea name="feedback" rows="3" maxlength="12000" class="mt-1 w-full rounded border px-3 py-2">{{ $isReviewForm ? old('feedback') : '' }}</textarea></label>
                                <button type="submit" name="outcome" value="approved" class="fs-button fs-button-primary">Approve</button>
                                <button type="submit" name="outcome" value="changes_requested" class="fs-button fs-button-outline">Request changes</button>
                            </form>
                        @endif
                    </details>
                @empty
                    <p>{{ $status === '' ? 'No submissions yet.' : 'No submissions match this status.' }}</p>
                @endforelse
                {{ $submissions->links() }}
            </section>
        @endif
    </section>
@endcomponent
