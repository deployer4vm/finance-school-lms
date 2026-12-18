@component(theme_service()->resolveThemeLayout('frontend'))
@slot('title', $lesson->title.' · Finance School')
@php
    $canComplete = ($lesson->type === 'reading' && trim($lesson->body ?? '') !== '') || $mediaAvailable;
    $pathParams = $pathContext ? ['path' => $pathContext] : [];
    $currentModuleQuiz = $moduleQuizzes[$lesson->course_module_id] ?? null;
@endphp
<article class="academy-player fs-page space-y-5" data-learning-player data-progress-url="{{ route('academy.learning.progress', [$enrollment->id, $lesson->id, ...$pathParams]) }}" data-resume-seconds="{{ $saved?->last_position_seconds ?? 0 }}">
    <header class="fs-player-heading">
        @if ($pathContext)
            <a class="fs-text-link" href="{{ route('academy.paths.track', $pathContext) }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back to learning path</a>
        @else
            <a class="fs-text-link" href="{{ route('academy.learning.index') }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> My Learning</a>
        @endif
        <h1>{{ $version->title }}</h1>
        <p>Progress · {{ $summary['completed'] }} of {{ $summary['total'] }} required lessons completed ({{ $summary['percent'] }}%)</p>
        <progress class="fs-progress" value="{{ $summary['percent'] }}" max="100" aria-label="Course progress">{{ $summary['percent'] }}%</progress>
        @if($enrollment->status === 'completed')<p role="status" class="font-medium">Semua materi wajib sudah kamu tandai selesai. {{ ($version->completion_rules['certificate_policy'] ?? null) === 'none' ? 'Kelas ini tidak menerbitkan sertifikat.' : ($certificate ? 'Periksa status sertifikatmu di bawah.' : 'Sertifikat menunggu pemeriksaan kelulusan.') }}</p>@endif
    </header>
    @if(session('status'))<p role="status" class="rounded-lg bg-green-50 p-4 text-green-800">{{ session('status') }}</p>@endif
    @if($errors->any())<div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <nav class="fs-player-tools" aria-label="Course tools">
        <a class="fs-text-link fs-outline-shortcut" href="#course-content">Course Content</a>
        <a class="fs-text-link" href="{{ route('academy.lesson-questions.index', [$enrollment->id, $lesson->id, ...$pathParams]) }}">Lesson Q&amp;A</a>
        @if($hasPretest)<a class="fs-text-link" href="{{ route('academy.pretest.show', $enrollment->id) }}">Pretest</a>@endif
        @if($hasAssessment)<a class="fs-text-link" href="{{ route('academy.assessment.show', $enrollment->id) }}">Assessment</a>@endif
        @if($version->practicalAssignment()->exists())<a class="fs-text-link" href="{{ route('academy.practical.show', $enrollment->id) }}">Practical Assignment</a>@endif
        @if($certificate)
            <a class="fs-text-link" href="{{ route('academy.certificates.show', $certificate->public_id) }}">View certificate</a>
        @else
            <a class="fs-text-link" href="{{ route('academy.certificates.index') }}">My Certificates</a>
        @endif
    </nav>
    @if ($awaitsReview)
        <a class="fs-button fs-button-primary" href="{{ route('academy.course-reviews.show', $enrollment->id) }}">Submit course review to finish</a>
    @elseif ($enrollment->status === 'completed' && $enrollment->completed_at)
        <a class="fs-text-link" href="{{ route('academy.course-reviews.show', $enrollment->id) }}">Review course</a>
    @endif
    <div class="fs-player-grid">
        <section class="fs-panel fs-lesson-content" aria-labelledby="lesson-title">
            <header class="fs-lesson-heading">
                <h2 id="lesson-title">{{ $lesson->title }}</h2>
                <p>{{ ['reading' => 'Reading', 'video' => 'Video', 'audio' => 'Audio', 'document' => 'Document'][$lesson->type] ?? $lesson->type }} · {{ $lesson->mandatory ? 'Required' : 'Optional' }}@if($saved?->completed_at) · Completed @endif</p>
            </header>
            @if($lesson->type === 'reading')
                @include('academy::formatted-content', ['text' => $lesson->body, 'html' => $lesson->body_html])
            @elseif($mediaAvailable && $lesson->type === 'video')
                <video data-lesson-media controls playsinline preload="metadata" class="aspect-video w-full rounded-lg bg-black" aria-label="{{ $lesson->title }}"><source src="{{ route('academy.learning.media', [$enrollment->id, $lesson->id]) }}" type="{{ $lesson->asset->mime_type }}">Browser ini belum mendukung pemutaran video.</video>
            @elseif($mediaAvailable && $lesson->type === 'audio')
                <audio data-lesson-media controls preload="metadata" class="w-full" aria-label="{{ $lesson->title }}"><source src="{{ route('academy.learning.media', [$enrollment->id, $lesson->id]) }}" type="{{ $lesson->asset->mime_type }}">Browser ini belum mendukung pemutaran audio.</audio>
            @elseif($mediaAvailable && $lesson->type === 'document')
                <p class="break-words">{{ $lesson->asset->original_name }}</p><a class="inline-block underline" href="{{ route('academy.learning.media', [$enrollment->id, $lesson->id]) }}" target="_blank" rel="noopener">Open PDF</a>
            @else
                <p role="alert">File materi belum tersedia. Hubungi pengelola kelas untuk memperbaikinya.</p>
            @endif
            @if($mediaAvailable && in_array($lesson->type, ['video', 'audio']))<div class="space-y-2"><p data-save-status role="status" class="text-sm text-slate-600 dark:text-neutral-300">Last saved position: {{ $saved?->last_position_seconds ?? 0 }} seconds. Playback resumes when the media is ready.</p><button data-save-position type="button" class="btn border border-slate-300">Save position</button></div>@endif
            @if($canComplete)
                <form method="POST" action="{{ route('academy.learning.progress', [$enrollment->id, $lesson->id, ...$pathParams]) }}" data-completion-form class="fs-lesson-footer space-y-3">
                    @csrf<input name="completed" type="hidden" value="1"><input name="position_seconds" data-position-field type="hidden" value="{{ $saved?->last_position_seconds ?? 0 }}">
                    <p class="text-sm text-slate-600 dark:text-neutral-300">Tandai materi selesai setelah kamu membacanya atau menyimaknya. Posisi video dan audio tersimpan agar kamu bisa melanjutkan dari bagian terakhir.</p>
                    <button class="fs-button fs-button-primary" @disabled($saved?->completed_at)>{{ $saved?->completed_at ? 'Completed' : 'Mark complete' }}</button>
                </form>
            @endif
            @if ($currentModuleQuiz && $currentModuleQuiz['eligible'] && (! $next || $next->course_module_id !== $lesson->course_module_id))
                <a class="fs-text-link" href="{{ route('academy.module-quiz.show', [$enrollment->id, $lesson->course_module_id]) }}">{{ $currentModuleQuiz['passed'] ? 'Review module quiz' : 'Open module quiz' }}</a>
            @endif
            <nav class="flex flex-wrap justify-between gap-4 border-t border-slate-200 pt-5 dark:border-neutral-700" aria-label="Lesson navigation">@if($previous)<a class="fs-text-link" href="{{ route('academy.learning.player', [$enrollment->id, $previous->id, ...$pathParams]) }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> Previous lesson</a>@endif @if ($next && ! isset($lockedLessonIds[$next->id]))
                    <a class="fs-text-link" href="{{ route('academy.learning.player', [$enrollment->id, $next->id, ...$pathParams]) }}">Next lesson <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
                @elseif ($next)
                    <span>Complete the earlier required lessons and module quizzes to unlock the next lesson.</span>
                @endif</nav>
        </section>
        <details open id="course-content" class="fs-panel fs-outline">
            <summary class="cursor-pointer font-semibold">Course Content</summary>
            <nav class="mt-4 space-y-5" aria-label="Course content">
            @foreach($version->modules as $module)
                <section class="space-y-2"><h2 class="break-words font-medium">{{ $module->title }}</h2><ol class="space-y-2 text-sm">
                @foreach($module->lessons as $item)
                    <li class="break-words">
                        @if (isset($lockedLessonIds[$item->id]))
                            <span class="fs-outline-link">{{ $item->title }}<span class="mt-1 block text-xs text-slate-600 dark:text-neutral-300"><i class="ph ph-lock" aria-hidden="true"></i> Locked</span></span>
                        @else
                            <a class="fs-outline-link" href="{{ route('academy.learning.player', [$enrollment->id, $item->id, ...$pathParams]) }}" @if($item->id === $lesson->id) aria-current="page" @endif>{{ $item->title }}<span class="mt-1 block text-xs text-slate-600 dark:text-neutral-300">{{ $progressRows->get($item->id)?->completed_at ? 'Completed' : ($item->mandatory ? 'Required' : 'Optional') }}</span></a>
                        @endif
                    </li>
                @endforeach
                </ol>
                @if (isset($moduleQuizzes[$module->id]))
                    @php($quiz = $moduleQuizzes[$module->id])
                    <div class="fs-outline-link">
                        @if ($quiz['eligible'])
                            <a class="underline" href="{{ route('academy.module-quiz.show', [$enrollment->id, $module->id]) }}">Module Quiz</a>
                            <span class="mt-1 block text-xs text-slate-600 dark:text-neutral-300">{{ $quiz['passed'] ? 'Passed' : ($quiz['required'] ? 'Required' : 'Optional') }}</span>
                        @else
                            <p>Module Quiz <span class="text-sm">· Locked</span></p>
                        @endif
                    </div>
                @endif
                </section>
            @endforeach
            </nav>
        </details>
    </div>
</article>
@endcomponent
