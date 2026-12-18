@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Lesson Q&A · Finance School')
    <section class="fs-page fs-section space-y-5">
        <a class="fs-text-link" href="{{ route('academy.learning.player', [$enrollment->id, $lesson->id, ...$pathParams]) }}">Back to lesson</a>
        <header class="fs-page-heading">
            <h1>Lesson Q&amp;A</h1>
            <p>{{ $lesson->title }}</p>
        </header>
        @include('theme::partials.form-feedback')
        <section class="fs-panel space-y-3 p-4" aria-labelledby="ask-question">
            <h2 class="text-lg font-semibold" id="ask-question">Ask a question</h2>
            <form action="{{ route('academy.lesson-questions.store', [$enrollment->id, $lesson->id, ...$pathParams]) }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
                <label class="block" for="question-text">Your question</label>
                <textarea id="question-text" name="body" minlength="5" maxlength="2000" required rows="4" class="form-input block w-full"
                          aria-describedby="question-sharing">{{ old('body') }}</textarea>
                <p class="text-sm" id="question-sharing">Pengajar dapat membagikan pertanyaan yang sudah dijawab. Identitas akun penanya hanya terlihat oleh tim pengajar.</p>
                <button class="fs-button fs-button-primary" type="submit">Send question</button>
            </form>
        </section>
        <section class="fs-panel divide-y" aria-labelledby="lesson-threads">
            <div class="p-4"><h2 class="text-lg font-semibold" id="lesson-threads">Questions</h2></div>
            @forelse ($questions as $question)
                <article class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="min-w-0 space-y-1">
                        <a class="fs-text-link break-words" href="{{ route('academy.lesson-questions.show', [$enrollment->id, $lesson->id, $question->public_id, ...$pathParams]) }}">
                            {{ Str::limit($question->body, 160) }}
                        </a>
                        <p class="text-sm">{{ $question->statusLabel() }} · {{ $question->enrollment_id === $enrollment->id ? 'Your question' : 'Shared with class' }}</p>
                    </div>
                </article>
            @empty
                <p class="p-4">No questions yet.</p>
            @endforelse
            @if ($questions->hasPages())<div class="p-4">{{ $questions->appends($pathParams)->links() }}</div>@endif
        </section>
    </section>
@endcomponent
