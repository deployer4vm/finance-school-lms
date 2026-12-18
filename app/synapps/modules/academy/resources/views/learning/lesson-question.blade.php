@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Question · Finance School')
    <section class="fs-page fs-section space-y-5">
        <a class="fs-text-link" href="{{ route('academy.lesson-questions.index', [$enrollment->id, $lesson->id, ...$pathParams]) }}">Back to Lesson Q&amp;A</a>
        <header class="fs-page-heading">
            <h1>{{ $lesson->title }}</h1>
            <p>{{ $question->statusLabel() }} · {{ $question->enrollment_id === $enrollment->id ? 'Your question' : 'Shared with class' }}</p>
        </header>
        @include('theme::partials.form-feedback')
        <article class="fs-panel space-y-3 p-4">
            <h2 class="text-lg font-semibold">Question</h2>
            <p class="whitespace-pre-wrap break-words">{{ $question->body }}</p>
        </article>
        <section class="fs-panel divide-y" aria-labelledby="lesson-replies">
            <div class="p-4"><h2 class="text-lg font-semibold" id="lesson-replies">Instructor replies</h2></div>
            @forelse ($answers as $answer)
                <article class="space-y-2 p-4">
                    <p class="text-sm"><time datetime="{{ $answer->created_at->toIso8601String() }}">{{ $answer->created_at->format('d M Y H:i T') }}</time></p>
                    <p class="whitespace-pre-wrap break-words">{{ $answer->body }}</p>
                </article>
            @empty
                <p class="p-4">No replies yet.</p>
            @endforelse
            @if ($answers->hasPages())<div class="p-4">{{ $answers->links() }}</div>@endif
        </section>
    </section>
@endcomponent
