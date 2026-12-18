@component(theme_service()->resolveThemeLayout('frontend'))
@php
    $stage = $module ? 'academy.module-quiz' : ($isPretest ? 'academy.pretest' : 'academy.assessment');
    $routeParams = $module ? [$enrollment->id, $module->id] : [$enrollment->id];
    $passed = collect($results)->contains('passed', true);
@endphp
<section class="fs-page fs-learner-sheet">
    <header class="fs-page-heading space-y-3">
        <a class="fs-text-link" href="{{ route('academy.learning.player', $enrollment->id) }}">Back to lesson</a>
        <h1>{{ $assessment->title }}</h1>
        <p>{{ $enrollment->version->title }} · Version {{ $enrollment->version->version }}@if ($module) · {{ $module->title }} @endif</p>
        @if ($isPretest)
            <p>Take this pretest once to measure what you know before studying. Your score is separate from the final assessment.</p>
        @else
            <p>Nilai minimum {{ $assessment->passing_percentage }}. Maksimal {{ $assessment->max_attempts }} percobaan, jeda setelah gagal {{ $assessment->cooldown_minutes }} menit. {{ $assessment->time_limit_minutes ? 'Durasi '.$assessment->time_limit_minutes.' menit.' : 'Tanpa batas waktu.' }}</p>
            @if ($module)
                <p class="text-sm">{{ $assessment->required_for_completion ? 'Required for course completion.' : 'Optional practice.' }} Review your answers after you pass or use all attempts.</p>
            @endif
        @endif
        @if ($assessment->drawsSample())
            <p>{{ $assessment->questions_per_attempt }} randomly selected {{ Str::plural('question', $assessment->questions_per_attempt) }} per attempt.</p>
        @endif
    </header>
    @if (session('status'))<p role="status" class="rounded-lg bg-green-50 p-4 text-green-800">{{ session('status') }}</p>@endif
    @if ($errors->any())<div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    @if ($attempt)
        <form method="POST" action="{{ route($stage.'.submit', [...$routeParams, $attempt['id']]) }}" data-assessment-form data-deadline="{{ $deadline ?? '' }}" data-server-time="{{ $serverTime }}" class="fs-panel">
            @csrf
            <h2>Attempt {{ $attempt['attempt_number'] }}</h2>
            @if ($deadline)<p data-assessment-clock role="status">Time limit: {{ $attempt['expires_at']->format('d M Y H:i:s T') }}. Waktu tetap berjalan saat halaman ditutup.</p>@endif
            <p class="text-sm">Jawaban tersimpan setelah dikirim. Jawab semua soal, lalu kirim. Jika waktu habis sebelum diterima server, percobaan bernilai 0.</p>
            @foreach ($questions as $question)
                <fieldset class="pt-2">
                    <legend class="font-medium">{{ $loop->iteration }}. {{ $question['prompt'] }}@if ($weighted) <span class="text-sm font-normal">({{ $question['points'] }} {{ Str::plural('point', $question['points']) }})</span>@endif</legend>
                    @foreach ($question['choices'] as $choiceIndex => $choice)
                        <label class="fs-learner-choice">
                            <input type="radio" name="answers[{{ $question['id'] }}]" value="{{ $choiceIndex }}" required @checked((string) old('answers.'.$question['id']) === (string) $choiceIndex && old('answers.'.$question['id']) !== null)>
                            <span>{{ $choice }}</span>
                        </label>
                    @endforeach
                </fieldset>
            @endforeach
            <button class="fs-button fs-button-primary">Submit answers</button>
        </form>
    @elseif (! $eligible)
        @if ($module)
            <p>Complete the required lessons and earlier required quizzes before starting this quiz.</p>
        @else
            <p>Selesaikan seluruh materi wajib sebelum memulai evaluasi. Jika ada Module Quiz wajib, selesaikan quiz itu juga.</p>
        @endif
    @elseif (! $passed && count($results) < $assessment->max_attempts)
        <form method="POST" action="{{ route($stage.'.start', $routeParams) }}">
            @csrf
            <button class="fs-button fs-button-primary">{{ $isPretest ? 'Start pretest' : (count($results) ? 'Try again' : ($module ? 'Start quiz' : 'Start assessment')) }}</button>
        </form>
    @elseif ($isPretest)
        <p class="font-semibold">{{ collect($results)->contains('status', 'submitted') ? 'Pretest submitted.' : 'Pretest time expired.' }}</p>
    @elseif ($passed)
        <p class="font-semibold">{{ $module ? 'Module quiz passed.' : 'Assessment passed.' }}</p>
    @else
        <p>Batas percobaan telah tercapai. Hubungi pengelola kelas bila perlu tindak lanjut.</p>
    @endif
    <section class="fs-panel">
        <h2>{{ $module ? 'Module Quiz History' : ($isPretest ? 'Pretest History' : 'Assessment History') }}</h2>
        @if (!$isPretest && $recordedScore !== null)
            <p class="font-semibold">{{ $assessment->score_policy === 'latest' ? 'Latest score' : 'Best score' }} <span>{{ number_format($recordedScore / 100, 2) }}%</span></p>
        @endif
        @forelse ($results as $result)
            <p>Attempt {{ $result['attempt_number'] }} · {{ $result['status'] === 'in_progress' ? 'In progress' : ($result['status'] === 'expired' ? 'Expired' : ($isPretest ? 'Submitted' : ($result['passed'] ? 'Passed' : 'Not passed'))) }}@if ($result['score_basis_points'] !== null) · Score {{ number_format($result['score_basis_points'] / 100, 2) }} @endif</p>
        @empty
            <p>Belum ada percobaan.</p>
        @endforelse
    </section>
    @if ($review !== [])
        <section class="fs-panel" aria-labelledby="answer-review">
            <h2 id="answer-review">Answer Review</h2>
            <ol class="list-decimal space-y-4 ps-5">
                @foreach ($review as $answer)
                    <li class="break-words">
                        <p class="font-semibold">{{ $answer['prompt'] }}</p>
                        <p>Your answer: {{ $answer['selected'] }}</p>
                        <p>Correct answer: {{ $answer['correct'] }}</p>
                        @if ($answer['explanation'])<p>{{ $answer['explanation'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
    @if ($awaitsReview)
        <a class="fs-button fs-button-primary" href="{{ route('academy.course-reviews.show', $enrollment->id) }}">Submit course review to finish</a>
    @elseif ($certificate)
        <a class="fs-text-link" href="{{ route('academy.certificates.show', $certificate->public_id) }}">View certificate</a>
    @elseif (! $module && $passed && ($enrollment->version->completion_rules['certificate_policy'] ?? '') === 'manual_review')
        <p>Sertifikat menunggu pemeriksaan kelulusan reviewer.</p>
    @endif
    <a class="fs-text-link" href="{{ route('academy.certificates.index') }}">My Certificates</a>
</section>
@endcomponent
