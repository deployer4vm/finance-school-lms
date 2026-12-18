@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Course Question · Finance School')
    <section class="fs-workspace">
        <a class="fs-text-link" href="{{ route('backend.academy.course-qa.index', ['course' => $question->enrollment->course->public_id]) }}">Back to Course Q&amp;A</a>
        <header class="fs-admin-heading">
            <div>
                <h1>{{ $question->lesson->title }}</h1>
                <p>{{ $question->enrollment->version->title }} · Version {{ $question->enrollment->version->version }}</p>
            </div>
        </header>
        @include('theme::partials.form-feedback')
        <article class="fs-panel space-y-3 p-4">
            <h2 class="text-lg font-semibold">Question</h2>
            <p class="text-sm">{{ $question->enrollment->user?->name ?? 'Former student' }} · {{ $question->statusLabel() }} · {{ $question->shared_at ? 'Shared with class' : 'Private' }}</p>
            <p class="whitespace-pre-wrap break-words">{{ $question->body }}</p>
            @if ($question->enrollment->course->status !== 'archived')
                <div class="flex flex-wrap gap-2">
                    @if ($question->answered_at)
                        <form action="{{ route('backend.academy.course-qa.moderate', [$question->public_id, $question->shared_at ? 'unshare' : 'share']) }}" method="POST">
                            @csrf
                            <button class="fs-button fs-button-outline" type="submit">{{ $question->shared_at ? 'Make private' : 'Share with class' }}</button>
                        </form>
                    @endif
                    <form action="{{ route('backend.academy.course-qa.moderate', [$question->public_id, $question->closed_at ? 'reopen' : 'close']) }}" method="POST">
                        @csrf
                        <button class="fs-button fs-button-outline" type="submit">{{ $question->closed_at ? 'Reopen question' : 'Close question' }}</button>
                    </form>
                </div>
            @endif
        </article>
        <section class="fs-panel divide-y" aria-labelledby="teacher-replies">
            <div class="p-4"><h2 class="text-lg font-semibold" id="teacher-replies">Instructor replies</h2></div>
            @forelse ($answers as $answer)
                <article class="space-y-2 p-4">
                    <p class="text-sm">{{ $answer->author?->name ?? 'Former instructor' }} · {{ $answer->created_at->format('d M Y H:i T') }}</p>
                    <p class="whitespace-pre-wrap break-words">{{ $answer->body }}</p>
                </article>
            @empty
                <p class="p-4">No replies yet.</p>
            @endforelse
            @if ($answers->hasPages())<div class="p-4">{{ $answers->links() }}</div>@endif
        </section>
        @if ($question->closed_at === null && $question->enrollment->course->status !== 'archived' && $question->enrollment->user_id !== auth()->id())
            <section class="fs-panel space-y-3 p-4">
                <h2 class="text-lg font-semibold">Reply</h2>
                <form action="{{ route('backend.academy.course-qa.answer', $question->public_id) }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
                    <label for="reply-text" class="block">Your reply</label>
                    <textarea id="reply-text" name="body" minlength="2" maxlength="5000" rows="4" required class="form-input block w-full">{{ old('body') }}</textarea>
                    <button class="fs-button fs-button-primary" type="submit">Send reply</button>
                </form>
            </section>
        @endif
    </section>
@endcomponent
