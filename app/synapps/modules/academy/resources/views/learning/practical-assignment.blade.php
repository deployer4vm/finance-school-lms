@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Practical Assignment · Finance School')
    <section class="fs-page fs-section space-y-5">
        <a class="fs-text-link" href="{{ route('academy.learning.player', $enrollment->id) }}">Back to course</a>
        <header class="fs-page-heading"><h1>{{ $assignment->title }}</h1><p>{{ $assignment->required ? 'Required for completion' : 'Optional' }}</p></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel space-y-4">
            @include('academy::formatted-content', ['text' => $assignment->instructions, 'html' => $assignment->instructions_html])
            @if ($assignment->minimum_score !== null)
                <p>Minimum score for approval {{ $assignment->minimum_score }} / 100.</p>
            @endif
            @if ($assignment->rubric)
                <section aria-labelledby="assignment-rubric" class="space-y-2">
                    <h2 id="assignment-rubric" class="text-lg font-semibold">Grading rubric</h2>
                    <ul class="space-y-1">
                        @foreach ($assignment->rubric as $criterion)
                            <li>{{ $criterion['label'] }} · {{ $criterion['max_points'] }} points</li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if($submissions->isEmpty() || $submissions->first()->status === 'changes_requested')
                <form method="POST" enctype="multipart/form-data" action="{{ route('academy.practical.submit', $enrollment->id) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="previous_revision" value="{{ $submissions->first()?->revision ?? 0 }}">
                    <label class="block">Response<textarea name="response" maxlength="12000" rows="5" class="mt-1 w-full rounded border px-3 py-2">{{ old('response') }}</textarea></label>
                    <label class="block">PDF attachment <span class="text-sm">(up to 10 MB)</span><input class="mt-1 block max-w-full" name="attachment" type="file" accept="application/pdf"></label>
                    <button class="fs-button fs-button-primary" type="submit">Submit assignment</button>
                </form>
            @endif
        </div>
        @if($submissions->isNotEmpty())
            <section class="space-y-3">
                <h2>Submission History</h2>
                @foreach($submissions as $submission)
                    <article class="fs-panel fs-editor-panel space-y-2">
                        <h3>Revision {{ $submission->revision }} · {{ Str::headline($submission->status) }}</h3>
                        @if($submission->response)<p class="fs-reading">{{ $submission->response }}</p>@endif
                        @if($submission->file_path)<a class="fs-text-link" href="{{ route('academy.practical.download', [$enrollment->id, $submission->id]) }}">Download attachment</a>@endif
                        @include('academy::learning.practical-grade')
                        @if($submission->feedback)<h4>Feedback</h4><p class="fs-reading">{{ $submission->feedback }}</p>@endif
                    </article>
                @endforeach
            </section>
        @endif
    </section>
@endcomponent
