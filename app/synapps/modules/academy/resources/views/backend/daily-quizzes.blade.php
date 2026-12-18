@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Daily Quizzes · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading"><div><h1>Daily Quizzes</h1><p>Schedule one question per day. Published questions are locked once their day begins.</p></div></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel space-y-4">
            <form action="{{ route('backend.academy.quizzes.index') }}" method="GET" class="fs-refine">
                <label>Quiz date (WIB)<input class="mt-1 block rounded border px-2 py-1" type="date" name="date" required value="{{ $date }}"></label>
                <button class="fs-button fs-button-outline" type="submit">Open date</button>
            </form>
            <form action="{{ route('backend.academy.quizzes.save') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="quiz_date" value="{{ $date }}">
                <fieldset @disabled(!$editable) class="space-y-3">
                    <label class="block">Question<textarea class="mt-1 w-full rounded border px-2 py-1" required name="question" rows="3" maxlength="3000">{{ old('question', $quiz?->question) }}</textarea></label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach(range(0, 3) as $index)
                            <label>Option {{ $index + 1 }}<input class="mt-1 w-full rounded border px-2 py-1" required name="choices[]" maxlength="500" value="{{ old('choices.'.$index, $quiz?->choices[$index] ?? '') }}"></label>
                        @endforeach
                        <label>Correct option<select name="correct_index" class="mt-1 block rounded border px-2 py-1">
                            @foreach(range(0, 3) as $index)
                                <option value="{{ $index }}" @selected((int) old('correct_index', $quiz?->correct_index ?? 0) === $index)>Option {{ $index + 1 }}</option>
                            @endforeach
                        </select></label>
                        <label>Status<select name="is_published" class="mt-1 block rounded border px-2 py-1">
                            <option value="0">Draft</option>
                            <option value="1" @selected(old('is_published', $quiz?->is_published))>Published</option>
                        </select></label>
                    </div>
                    <label class="block">Explanation after answering<textarea class="mt-1 w-full rounded border px-2 py-1" name="explanation" rows="3" maxlength="4000">{{ old('explanation', $quiz?->explanation) }}</textarea></label>
                    @if($editable)<button class="fs-button fs-button-primary" type="submit">Save quiz</button>@endif
                </fieldset>
            </form>
        </div>
        <section class="fs-panel fs-editor-panel space-y-3">
            <h2>Quiz Schedule</h2>
            <ul class="fs-quiz-schedule">
                @forelse($scheduled as $item)
                    <li>
                        <a href="{{ route('backend.academy.quizzes.index', ['date' => $item->quiz_date]) }}" @if ((string) $item->quiz_date === $date) aria-current="date" @endif>
                            <span>
                                <time datetime="{{ $item->quiz_date }}">{{ $item->quiz_date }}</time>
                                <small>{{ number_format($item->attempts_count) }} {{ Str::plural('attempt', $item->attempts_count) }}</small>
                            </span>
                            <span class="fs-status {{ $item->is_published ? 'fs-status-published' : '' }}">{{ $item->is_published ? 'Published' : 'Draft' }}</span>
                        </a>
                    </li>
                @empty
                    <li>No quizzes scheduled.</li>
                @endforelse
            </ul>
            {{ $scheduled->links() }}
        </section>
    </section>
@endcomponent
