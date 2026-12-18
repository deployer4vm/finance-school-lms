@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Achievements · Finance School')
    <section class="fs-page fs-section space-y-5">
        <a class="fs-text-link" href="{{ route('academy.learning.index') }}">My Learning</a>
        <header class="fs-page-heading"><h1>Achievements</h1><p>Lihat pencapaian, lalu coba satu latihan singkat setiap hari.</p></header>
        <dl class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <div class="fs-panel p-4"><dt>Learning XP</dt><dd class="text-xl font-semibold">{{ $summary['xp'] }} XP</dd></div>
            <div class="fs-panel p-4"><dt>Current streak</dt><dd class="text-xl font-semibold">{{ $summary['streak'] }} {{ Str::plural('day', $summary['streak']) }}</dd></div>
            <div class="fs-panel p-4"><dt>Completed courses</dt><dd class="text-xl font-semibold">{{ $summary['courses'] }}</dd></div>
            <div class="fs-panel p-4"><dt>Correct daily quizzes</dt><dd class="text-xl font-semibold">{{ $summary['quizzes'] }}</dd></div>
        </dl>
        @include('theme::partials.form-feedback')
        <section class="fs-panel fs-editor-panel space-y-3">
            <header><h2>Daily Quiz</h2><p>{{ $date }} · WIB</p></header>
            @if(!$quiz)
                <p>No quiz scheduled for today.</p>
            @elseif($attempt)
                <p class="fs-reading">{{ $quiz->question }}</p>
                <p role="status">{{ $attempt->is_correct ? 'Correct · +'.\SynApps\Modules\Academy\Services\LearningAchievements::QUIZ_XP.' XP' : 'Incorrect' }}</p>
                <p>Correct answer · {{ $quiz->choices[$quiz->correct_index] }}</p>
                @if($quiz->explanation)<div class="fs-reading">{{ $quiz->explanation }}</div>@endif
            @else
                <form method="POST" action="{{ route('academy.achievements.answer', $quiz->id) }}" class="space-y-4">
                    @csrf
                    <fieldset class="space-y-3">
                        <legend class="mb-3">{{ $quiz->question }}</legend>
                        @foreach($quiz->choices as $index => $choice)
                            <label class="flex items-start gap-2 rounded border px-3 py-2">
                                <input type="radio" name="answer" value="{{ $index }}" required class="mt-1"> <span>{{ $choice }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    <button class="fs-button fs-button-primary" type="submit">Submit answer</button>
                </form>
            @endif
        </section>
        <section class="fs-panel fs-editor-panel space-y-3">
            <h2>Badges</h2>
            <ul class="flex flex-wrap gap-3">
                @forelse($summary['badges'] as $badge)
                    <li class="rounded-full border px-3 py-1">{{ $badge }}</li>
                @empty
                    <li>No badges earned yet.</li>
                @endforelse
            </ul>
            <p>Materi selesai memberi {{ \SynApps\Modules\Academy\Services\LearningAchievements::LESSON_XP }} XP, Course selesai {{ \SynApps\Modules\Academy\Services\LearningAchievements::COURSE_XP }} XP, dan jawaban benar pada Daily Quiz {{ \SynApps\Modules\Academy\Services\LearningAchievements::QUIZ_XP }} XP. Setiap Module Quiz yang lulus memberi {{ \SynApps\Modules\Academy\Services\LearningAchievements::MODULE_QUIZ_XP }} XP ({{ $summary['module_quizzes'] }} lulus).</p>
        </section>
    </section>
@endcomponent
