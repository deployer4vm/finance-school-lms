@component(theme_service()->resolveThemeLayout('app'))
@slot('title', 'Course Editor · Finance School')
@php
    $button = 'fs-button fs-button-primary';
    $input = 'mt-2 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2';
@endphp
<div class="academy-editor fs-workspace">
    <a class="fs-text-link" href="{{ route('backend.academy.courses.index') }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back to courses</a>
    <header class="fs-admin-heading">
        <div><p class="fs-kicker">Course Editor</p><h1>{{ $version->title }}</h1></div>
        <div class="fs-actions"><span>Version {{ $version->version }}</span>@include('academy::backend.status', ['status' => $course->status === 'archived' ? 'archived' : $version->workflow_status])</div>
    </header>
    <nav class="fs-editor-nav" aria-label="On this page">
        <a href="#curriculum">Curriculum</a>
        <a href="#rules">Settings</a>
        <a href="#editorial">Review and Publishing</a>
        @if($canEdit)<a href="#feedback">Student Feedback</a>@endif
    </nav>
    @if(session('status'))<p role="status" class="rounded-lg bg-green-50 p-4 text-green-800">{{ session('status') }}</p>@endif
    @if($errors->any())<div role="alert" class="space-y-2 rounded-lg bg-red-50 p-4 text-red-800"><p>Perubahan belum disimpan:</p><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if(!$editable)<p class="rounded-lg border border-slate-300 p-4">Konten terkunci saat review, setelah disetujui, atau setelah terbit. Reviewer dapat meminta perbaikan; versi terbit memerlukan draft revisi baru.</p>@endif
    <div class="fs-editor-grid">
    <section id="curriculum" class="fs-panel fs-editor-panel space-y-6">
        <h2 class="text-xl font-semibold">Curriculum</h2>
        <p class="text-sm text-slate-600 dark:text-neutral-300">Urutan lebih kecil tampil lebih dahulu. Jika sama, item yang dibuat lebih dahulu tampil di atas.</p>
        @forelse($version->modules as $module)
            <section class="space-y-5 border-t border-slate-200 pt-6 dark:border-neutral-700">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="break-words text-lg font-semibold">{{ $module->position }}. {{ $module->title }}</h3>
                    <a class="fs-button fs-button-outline" href="{{ route('backend.academy.courses.module-quiz', [$course->public_id, $module->id]) }}"><i class="ph ph-exam" aria-hidden="true"></i> Module Quiz</a>
                </div>
                @if($editable)
                    <details><summary class="cursor-pointer underline">Edit module</summary>
                        <form method="POST" action="{{ route('backend.academy.courses.modules.update', [$course->public_id, $module->id]) }}" class="mt-4 space-y-3">@csrf @method('PUT')<input name="version_id" type="hidden" value="{{ $version->id }}"><label class="academy-field block">Module title<input name="title" required maxlength="255" value="{{ $module->title }}" class="{{ $input }}"></label><label class="academy-field block">Module order<input name="position" type="number" required min="0" max="10000" value="{{ $module->position }}" class="{{ $input }}"></label><button class="{{ $button }}">Save module</button></form>
                    </details>
                @endif
                <ol class="space-y-5">
                    @forelse($module->lessons as $lesson)
                        <li class="space-y-3 rounded-lg border border-slate-200 p-4 dark:border-neutral-700">
                            <div class="grid gap-2">
                                <h4 class="break-words font-semibold">{{ $lesson->position }}. {{ $lesson->title }}</h4>
                                <ul class="flex flex-wrap gap-1.5" aria-label="Lesson details">
                                    <li class="fs-status">{{ ['reading'=>'Reading','video'=>'Video','audio'=>'Audio','document'=>'Document'][$lesson->type] ?? Str::headline($lesson->type) }}</li>
                                    <li class="fs-status">{{ $lesson->mandatory ? 'Required' : 'Optional' }}</li>
                                    <li class="fs-status {{ $lesson->is_preview ? 'fs-status-published' : '' }}">{{ $lesson->is_preview ? 'Public preview' : 'Enrolled users' }}</li>
                                </ul>
                            </div>
                            @if($lesson->asset)
                                <p class="break-words text-sm">File: {{ $lesson->asset->original_name }} · {{ number_format($lesson->asset->size_bytes / 1024 / 1024, 2) }} MB</p>
                                <a class="inline-block underline" href="{{ route('backend.academy.courses.lessons.media', [$course->public_id, $module->id, $lesson->id]) }}" target="_blank" rel="noopener">Preview private file</a>
                            @endif
                            @if($editable)
                                <details @if(old('_form') === 'lesson-'.$lesson->id) open @endif><summary class="cursor-pointer underline">Edit lesson</summary><div class="mt-4">@include('academy::backend.lesson-form', ['lesson' => $lesson])</div></details>
                                @if(in_array($lesson->type, ['video', 'audio', 'document']))
                                    <details><summary class="cursor-pointer underline">{{ $lesson->asset ? 'Replace lesson file' : 'Upload lesson file' }}</summary><form method="POST" enctype="multipart/form-data" action="{{ route('backend.academy.courses.lessons.upload', [$course->public_id, $module->id, $lesson->id]) }}" class="mt-4 space-y-3">@csrf<input name="version_id" type="hidden" value="{{ $version->id }}"><label class="academy-field block">Lesson file<input type="file" name="material" required accept="{{ ['video'=>'.mp4,.webm','audio'=>'.mp3,.wav,.ogg','document'=>'.pdf'][$lesson->type] }}" class="mt-2 w-full"></label><p class="text-sm text-slate-600 dark:text-neutral-300">Maksimal 100 MB. Video: MP4/WebM; audio: MP3/WAV/OGG; dokumen: PDF. Format harus sesuai jenis materi. Mengganti file draft tidak mengubah file versi terbit sebelumnya.</p><button class="{{ $button }}">Upload private file</button></form></details>
                                @endif
                                <details><summary class="cursor-pointer text-sm text-red-700 dark:text-red-400">Delete lesson</summary><form method="POST" action="{{ route('backend.academy.courses.lessons.delete', [$course->public_id, $module->id, $lesson->id]) }}" class="mt-3 space-y-3">@csrf @method('DELETE')<input name="version_id" type="hidden" value="{{ $version->id }}"><p class="text-sm">Materi ini akan dihapus dari draft. Tindakan ini tidak memiliki tombol pulihkan.</p><button class="btn border border-red-700 text-red-700 dark:text-red-400">Delete lesson</button></form></details>
                            @else
                                <details>
                                    <summary class="cursor-pointer underline">Review lesson content</summary>
                                    <div class="mt-3 break-words">
                                        @if ($lesson->type === 'reading')
                                            @include('academy::formatted-content', ['text' => $lesson->body, 'html' => $lesson->body_html])
                                        @else
                                            {{ $lesson->config['source_url'] ?? 'Sumber belum diisi' }}
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-600 dark:text-neutral-300">Modul ini belum memiliki materi.</li>
                    @endforelse
                </ol>
                @if($editable)
                    <details @if(old('_form') === 'lesson-new-'.$module->id) open @endif><summary class="cursor-pointer font-medium underline">Add lesson to {{ $module->title }}</summary><div class="mt-4">@include('academy::backend.lesson-form', ['lesson' => null])</div></details>
                    @if($module->lessons->isEmpty())<details><summary class="cursor-pointer text-sm text-red-700 dark:text-red-400">Delete empty module</summary><form class="mt-3" method="POST" action="{{ route('backend.academy.courses.modules.delete', [$course->public_id, $module->id]) }}">@csrf @method('DELETE')<input name="version_id" type="hidden" value="{{ $version->id }}"><button class="btn border border-red-700 text-red-700 dark:text-red-400">Delete module</button></form></details>@endif
                @endif
            </section>
        @empty
            <p>Belum ada modul. Tambahkan modul pertama, lalu isi materi di dalamnya.</p>
        @endforelse
        @if($editable)
            <details @if($version->modules->isEmpty()) open @endif><summary class="cursor-pointer font-medium underline">Add module</summary><form method="POST" action="{{ route('backend.academy.courses.modules.store', $course->public_id) }}" class="mt-4 space-y-3">@csrf<input name="version_id" type="hidden" value="{{ $version->id }}"><label class="academy-field block">Module title<input name="title" required maxlength="255" class="{{ $input }}"></label><label class="academy-field block">Module order<input name="position" type="number" required min="0" max="10000" value="{{ $version->modules->count() }}" class="{{ $input }}"></label><button class="{{ $button }}">Add module</button></form></details>
        @endif
    </section>
    <div class="fs-editor-side">
    <section id="rules" class="fs-panel fs-editor-panel space-y-4">
        <h2 class="text-xl font-semibold">Settings</h2>
        <p class="text-sm text-slate-600 dark:text-neutral-300">Kebijakan wajib dipilih sebelum pengajuan. Penyelesaian materi wajib dicatat oleh player. Evaluasi dan sertifikat mengikuti kebijakan versi kelas.</p>
        <form method="POST" action="{{ route('backend.academy.courses.policy', $course->public_id) }}">@csrf @method('PUT')<input name="version_id" type="hidden" value="{{ $version->id }}"><fieldset @disabled(!$editable) class="space-y-4">
            <label class="academy-field block">Completion rule<select name="type" required class="{{ $input }} bg-white text-slate-900 dark:bg-neutral-800 dark:text-white"><option value="">Select a rule</option><option value="all_mandatory_lessons" @selected(($version->completion_rules['type'] ?? '') === 'all_mandatory_lessons')>Complete all required lessons</option></select></label>
            <div class="space-y-2">
                <input type="hidden" name="ordered_lessons" value="0">
                <label class="academy-field block">
                    <input type="checkbox" name="ordered_lessons" value="1" @checked(old('ordered_lessons', $version->completion_rules['ordered_lessons'] ?? false))>
                    Unlock lessons in order
                </label>
                <p>Students complete earlier required lessons before opening later ones. Optional lessons can be skipped.</p>
            </div>
            <div class="space-y-1">
                <input type="hidden" name="review_required" value="0">
                <label class="academy-field flex items-center gap-2">
                    <input type="checkbox" name="review_required" value="1" @checked(old('review_required', $version->requiresCourseReview()))>
                    Require a course review for completion
                </label>
                <p class="text-sm">Students can leave any rating after completing the required learning activities. Written feedback is optional.</p>
            </div>
            <label class="academy-field block">Certificate policy<select name="certificate_policy" required class="{{ $input }} bg-white text-slate-900 dark:bg-neutral-800 dark:text-white"><option value="">Select a policy</option><option value="none" @selected(($version->completion_rules['certificate_policy'] ?? '') === 'none')>No certificate</option><option value="after_assessment" @selected(($version->completion_rules['certificate_policy'] ?? '') === 'after_assessment')>Issue after passing the assessment and completing required lessons</option><option value="manual_review" @selected(($version->completion_rules['certificate_policy'] ?? '') === 'manual_review')>Require a completion review</option></select></label>
            @if($editable)<button class="{{ $button }}">Save course settings</button>@endif
        </fieldset></form>
    </section>
    <section class="fs-panel fs-editor-panel space-y-4">
        <h2 class="text-xl font-semibold">Assignments</h2>
        <p>Instructors: {{ $course->instructors->pluck('name')->join(', ') ?: 'Unassigned' }}</p><p>Reviewer: {{ $course->reviewers->pluck('name')->join(', ') ?: 'Unassigned' }}</p>
        @if($canAssign && $version->isEditable() && $course->status !== 'archived')
            <form method="POST" action="{{ route('backend.academy.courses.assignments', $course->public_id) }}" class="space-y-4">@csrf @method('PUT')<input name="version_id" type="hidden" value="{{ $version->id }}">
                <fieldset class="space-y-2"><legend class="mb-2 font-medium">Select instructors</legend>@forelse($instructors as $candidate)<label class="flex items-start gap-3"><input type="checkbox" name="instructor_ids[]" value="{{ $candidate->id }}" @checked($course->instructors->contains('id', $candidate->id))><span>{{ $candidate->name }} (#{{ $candidate->id }})</span></label>@empty<p>Belum ada instruktur aktif dengan izin yang sesuai.</p>@endforelse</fieldset>
                <fieldset class="space-y-2"><legend class="mb-2 font-medium">Select independent reviewers</legend>@forelse($reviewers as $candidate)<label class="flex items-start gap-3"><input type="checkbox" name="reviewer_ids[]" value="{{ $candidate->id }}" @checked($course->reviewers->contains('id', $candidate->id))><span>{{ $candidate->name }} (#{{ $candidate->id }})</span></label>@empty<p>Belum ada reviewer aktif dengan izin yang sesuai.</p>@endforelse</fieldset>
                <p class="text-sm text-slate-600 dark:text-neutral-300">Reviewer harus berbeda dari pembuat, pengaju, dan instruktur kelas.</p><button class="{{ $button }}">Save assignments</button>
            </form>
        @endif
    </section>
    </div>
    </div>
    <section id="editorial" class="fs-panel fs-editor-panel space-y-4">
        <h2 class="text-xl font-semibold">Review and Publishing</h2>
        @if($version->review_note)<p class="whitespace-pre-line rounded-lg border border-slate-300 p-4">Reviewer note: {{ $version->review_note }}</p>@endif
        @if($editable)<form method="POST" action="{{ route('backend.academy.courses.transition', $course->public_id) }}">@csrf<input name="version_id" type="hidden" value="{{ $version->id }}"><input name="action" type="hidden" value="submit"><p class="mb-3">Pastikan identitas, materi wajib, aturan kelas, instruktur, dan reviewer sudah lengkap. Konten dikunci saat diajukan.</p><button class="{{ $button }}">Submit for review</button></form>@endif
        @if($canReview && $version->workflow_status === 'in_review')
            @include('academy::backend.review-form')
        @endif
        @if($canEdit && in_array($version->workflow_status, ['in_review', 'approved']) && $course->status !== 'archived')
            <details><summary class="cursor-pointer underline">Withdraw for revision</summary><form method="POST" action="{{ route('backend.academy.courses.transition', $course->public_id) }}" class="mt-4 space-y-3">@csrf<input name="version_id" type="hidden" value="{{ $version->id }}"><input name="action" type="hidden" value="withdraw"><label class="academy-field block">Reason for withdrawal<textarea name="note" required maxlength="5000" rows="3" class="{{ $input }}"></textarea></label><p>Persetujuan sebelumnya dibatalkan. Versi harus diajukan dan direview kembali sebelum terbit.</p><button class="btn border border-slate-300">Withdraw submission</button></form></details>
        @endif
        @if($actor->can('academy.publish.update') && $version->workflow_status === 'approved')<form method="POST" action="{{ route('backend.academy.courses.transition', $course->public_id) }}" class="space-y-3">@csrf<input name="version_id" type="hidden" value="{{ $version->id }}"><input name="action" type="hidden" value="publish"><p>Judul, ringkasan, silabus, dan bacaan preview versi ini akan tampil di katalog publik.</p><button class="{{ $button }}">Publish course</button></form>@endif
        @if($canEdit && $version->published_at && $course->status === 'published')<form method="POST" action="{{ route('backend.academy.courses.revision', $course->public_id) }}" class="space-y-3">@csrf<input name="version_id" type="hidden" value="{{ $version->id }}"><p>Salin konten ke draft versi baru. Versi terbit dan enrollment peserta tetap dipertahankan.</p><button class="{{ $button }}">Create revision</button></form>@endif
        @if($course->status === 'published')<a class="inline-block underline" href="{{ route('academy.courses.show', $course->slug) }}">View published course</a>@endif
        <h3 class="pt-4 font-semibold">Editorial history</h3>
        <ul class="space-y-2 text-sm">@forelse($history as $event)<li class="break-words">{{ $event->created_at }} · {{ \SynApps\Modules\Academy\Models\CourseVersion::WORKFLOW_ACTIONS[$event->action] ?? $event->action }} · Account #{{ $event->actor_id }}@if($event->note)<p class="whitespace-pre-line">{{ $event->note }}</p>@endif</li>@empty<li>Belum ada pengajuan atau keputusan editorial.</li>@endforelse</ul>
    </section>
    @if ($canEdit)
        <section id="feedback" class="fs-panel space-y-4 p-4 md:p-6" aria-labelledby="student-feedback">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="student-feedback" class="text-xl font-semibold">Student Feedback</h2>
                <a class="fs-text-link" href="{{ route('backend.academy.courses.feedback', $course->public_id) }}">View feedback report</a>
            </header>
            <ul class="space-y-3">
                @forelse ($studentReviews as $review)
                    <li class="rounded-lg border border-slate-300 p-4">
                        <p class="font-medium">{{ $review->rating }} out of 5</p>
                        @if (filled($review->comment))
                            <p class="mt-1 break-words whitespace-pre-line">{{ $review->comment }}</p>
                            <p class="mt-2 text-sm">{{ $review->share_comment ? 'Public comment' : 'Course team only' }}</p>
                        @endif
                    </li>
                @empty
                    <li>No student feedback yet.</li>
                @endforelse
            </ul>
        </section>
    @endif
</div>
@endcomponent
