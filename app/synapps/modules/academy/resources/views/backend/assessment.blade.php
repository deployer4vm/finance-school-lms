@component(theme_service()->resolveThemeLayout('app'))
@php($settingsValue = fn ($key, $fallback = null) => old('_form') === 'assessment-settings' ? old($key, $fallback) : $fallback)
@php($stage = 'backend.academy.courses.'.($module ? 'module-quiz' : ($isPretest ? 'pretest' : 'assessment')))
@php($questionsRoute = 'backend.academy.courses.'.($module ? 'module-quiz.questions' : ($isPretest ? 'pretest.questions' : 'questions')))
@php($assessmentParams = $module ? [$course->public_id, $module->id] : [$course->public_id])
@php($heading = $module ? 'Module Quiz' : ($isPretest ? 'Pretest' : 'Assessment'))
@php($input = 'mt-2 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2')
<div class="academy-editor fs-workspace">
    <a class="fs-text-link" href="{{ route('backend.academy.courses.curriculum', $course->public_id) }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back to curriculum</a>
    <header class="fs-admin-heading">
        <div><h1>{{ $heading }}: {{ $module?->title ?? $version->title }}</h1><p>Version {{ $version->version }}. Pilihan ganda dengan empat opsi dan satu jawaban benar. Pengaturan dan soal terkunci saat review atau setelah terbit.</p>
            @if($isPretest)<p>Students can take the pretest once. Its score is recorded separately from course completion.</p>@endif
        </div>
    </header>
    @include('theme::partials.form-feedback')
    <form class="fs-panel fs-editor-panel" method="POST" action="{{ route($stage.'.settings', $assessmentParams) }}">@csrf @method('PUT')<input name="_form" type="hidden" value="assessment-settings"><input type="hidden" name="version_id" value="{{ $version->id }}"><fieldset @disabled(!$editable) class="space-y-4">
        <label class="academy-field block">{{ $heading }} title<input name="title" required maxlength="255" class="{{ $input }}" value="{{ $settingsValue('title', $assessment?->title) }}"></label>
        @unless($isPretest)<div class="grid gap-4 sm:grid-cols-2"><label class="academy-field block">Passing score (1–100)<input name="passing_percentage" type="number" required min="1" max="100" value="{{ $settingsValue('passing_percentage', $assessment?->passing_percentage) }}" class="{{ $input }}"></label><label class="academy-field block">Maximum attempts (1–20)<input name="max_attempts" type="number" required min="1" max="20" value="{{ $settingsValue('max_attempts', $assessment?->max_attempts) }}" class="{{ $input }}"></label><label class="academy-field block">Cooldown after a failed attempt (minutes, 0 for none)<input name="cooldown_minutes" type="number" required min="0" max="10080" value="{{ $settingsValue('cooldown_minutes', $assessment?->cooldown_minutes) }}" class="{{ $input }}"></label><label class="academy-field block">Scoring policy<select name="score_policy" required class="{{ $input }}"><option value="">Select a policy</option><option value="best" @selected($settingsValue('score_policy', $assessment?->score_policy) === 'best')>Best score</option><option value="latest" @selected($settingsValue('score_policy', $assessment?->score_policy) === 'latest')>Latest score</option></select></label></div>@endunless
        <label class="academy-field block">Time limit<select name="timer_mode" required class="{{ $input }}"><option value="">Select a timer mode</option><option value="untimed" @selected($settingsValue('timer_mode', $assessment ? ($assessment->time_limit_minutes ? 'timed' : 'untimed') : '') === 'untimed')>Untimed</option><option value="timed" @selected($settingsValue('timer_mode', $assessment?->time_limit_minutes ? 'timed' : '') === 'timed')>Timed</option></select></label><label class="academy-field block">Time limit (minutes)<input name="time_limit_minutes" type="number" min="1" max="1440" value="{{ $settingsValue('time_limit_minutes', $assessment?->time_limit_minutes) }}" class="{{ $input }}"></label>
        <fieldset class="grid gap-4 rounded-lg border border-slate-300 p-4 sm:grid-cols-2" aria-describedby="question-delivery-help">
            <legend class="px-1 font-semibold">Question delivery</legend>
            <label class="academy-field block">Question selection
                <select name="question_mode" class="{{ $input }}">
                    @foreach ($questionModes as $mode => $label)
                        <option value="{{ $mode }}" @selected($settingsValue('question_mode', $assessment?->question_mode ?? 'ordered') === $mode)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="academy-field block">Questions per attempt
                <input name="questions_per_attempt" type="number" min="1" max="100" value="{{ $settingsValue('questions_per_attempt', $assessment?->questions_per_attempt) }}" class="{{ $input }}">
            </label>
            <p id="question-delivery-help" class="text-sm sm:col-span-2">Enter a count for a random draw. The same questions stay in place until each attempt ends.@if (isset($questionModes['module_pool'])) Drawing from Module Quizzes uses this course version’s quiz questions and their points. @endif</p>
        </fieldset>
        @if ($module)
            <div>
                <input type="hidden" name="required_for_completion" value="0">
                <label class="academy-field flex items-center gap-2">
                    <input type="checkbox" name="required_for_completion" value="1" @checked($settingsValue('required_for_completion', $assessment?->required_for_completion))>
                    Required for course completion
                </label>
                <p class="mt-2 text-sm">Students first complete the required lessons. In an ordered course, passing a required quiz unlocks the next module.</p>
            </div>
        @endif
        <p class="text-sm">Waktu dihitung server sejak percobaan dimulai. Jika waktu habis sebelum diterima server, percobaan bernilai 0 dan tetap memakai satu kesempatan. Batas dan jeda harus dipilih sesuai kebijakan kelas.</p>
        @if($editable)<button class="fs-button fs-button-primary">Save settings</button>@endif
    </fieldset></form>
    @if ($results && ! $editable)
        <section aria-labelledby="pretest-results" class="fs-panel fs-editor-panel space-y-2">
            <h2 id="pretest-results" class="text-xl font-semibold">Pretest Results</h2>
            <p>{{ $results->submissions }} {{ Str::plural('submission', $results->submissions) }}@if ($results->submissions) · Average score {{ number_format($results->average / 100, 2) }} out of 100 @endif</p>
        </section>
    @endif
    @if($assessment)
    <section class="fs-panel fs-editor-panel space-y-5"><h2>{{ $heading }} questions</h2>
        @if ($assessment->question_mode === 'module_pool')
            <p class="text-sm">This assessment draws from Module Quizzes. The questions below are available if you switch to another selection mode.</p>
        @endif
        @forelse($assessment->questions as $question)
            <details class="rounded-lg border border-slate-300 p-4" @if(old('_form') === 'question-'.$question->id) open @endif><summary class="cursor-pointer font-medium">{{ $question->position }}. {{ $question->prompt }}</summary><div class="mt-4">@include('academy::backend.question-form', ['question' => $question])</div>
            @if($editable)<form class="mt-4" method="POST" action="{{ route($questionsRoute.'.delete', [...$assessmentParams, $question->id]) }}">@csrf @method('DELETE')<input type="hidden" name="version_id" value="{{ $version->id }}"><label class="flex gap-2"><input type="checkbox" required> Remove this question from the draft</label><button class="btn mt-3 border border-red-700 text-red-700">Delete question</button></form>@endif
            @if ($canManageBank)
                <form method="POST" action="{{ route($questionsRoute.'.bank-copy', [...$assessmentParams, $question->id]) }}" class="mt-4">
                    @csrf
                    <input type="hidden" name="version_id" value="{{ $version->id }}">
                    <button class="fs-button fs-button-outline" type="submit">Save to Question Bank</button>
                </form>
            @endif
            </details>
        @empty<p>No questions added to this assessment.</p>@endforelse
        @if($editable)<details open><summary class="cursor-pointer font-semibold">Add question</summary><div class="mt-4">@include('academy::backend.question-form', ['question' => null])</div></details>@endif
    </section>
    @if ($bankQuestions !== null)
        @include('academy::backend.question-bank.picker')
    @endif
    @if($editable)<details><summary class="cursor-pointer text-red-700">Delete draft {{ strtolower($heading) }}</summary><form method="POST" action="{{ route($stage.'.remove', $assessmentParams) }}" class="mt-4 space-y-3">@csrf @method('DELETE')<input type="hidden" name="version_id" value="{{ $version->id }}"><label class="flex gap-2"><input type="checkbox" required> Delete all questions and settings in this draft</label><button class="btn border border-red-700 text-red-700">Delete draft {{ strtolower($heading) }}</button></form></details>@endif
    @endif
</div>
@endcomponent
