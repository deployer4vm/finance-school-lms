@php
    $formId = 'lesson-'.($lesson?->id ?? 'new-'.$module->id);
    $value = fn ($field, $fallback = null) => old('_form') === $formId ? old($field, $fallback) : $fallback;
@endphp
<form method="POST" action="{{ $lesson ? route('backend.academy.courses.lessons.update', [$course->public_id, $module->id, $lesson->id]) : route('backend.academy.courses.lessons.store', [$course->public_id, $module->id]) }}" class="space-y-4">
    @csrf
    @if($lesson) @method('PUT') @endif
    <input type="hidden" name="_form" value="{{ $formId }}">
    <input type="hidden" name="version_id" value="{{ $version->id }}">
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="academy-field block">Lesson title<input required name="title" maxlength="255" value="{{ $value('title', $lesson?->title) }}" class="mt-2 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2"></label>
        <label class="academy-field block">Urutan<input required name="position" type="number" min="0" max="10000" value="{{ $value('position', $lesson?->position ?? $module->lessons->count()) }}" class="mt-2 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2"></label>
        <label class="academy-field block">Lesson type<select name="type" class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 dark:bg-neutral-800 dark:text-white">@foreach(['reading' => 'Reading', 'video' => 'Video', 'audio' => 'Audio', 'document' => 'Document'] as $key => $label)<option value="{{ $key }}" @selected($value('type', $lesson?->type ?? 'reading') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label class="academy-field block">Required<select name="mandatory" class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 dark:bg-neutral-800 dark:text-white"><option value="1" @selected($value('mandatory', $lesson?->mandatory ?? true))>Yes</option><option value="0" @selected(!$value('mandatory', $lesson?->mandatory ?? true))>No</option></select></label>
    </div>
    @include('academy::backend.rich-text', ['id' => $formId.'-body', 'name' => 'body', 'label' => 'Reading content', 'value' => $value('body', $lesson?->body), 'html' => $value('body_html', $lesson?->body_html), 'limit' => 100000, 'rows' => 6, 'help' => 'Wajib untuk materi bertipe Reading.'])
    <label class="academy-field block">Media source<select name="media_source" class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 dark:bg-neutral-800 dark:text-white"><option value="upload" @selected($value('media_source', ($lesson?->config['source_url'] ?? null) ? 'url' : 'upload') === 'upload')>Upload a private file after saving</option><option value="url" @selected($value('media_source', ($lesson?->config['source_url'] ?? null) ? 'url' : 'upload') === 'url')>Reference URL (unavailable to learners)</option></select></label>
    <label class="academy-field block">Media source URL<input name="source_url" type="url" maxlength="2048" value="{{ $value('source_url', ($lesson?->config['source_url'] ?? null) ?? '') }}" class="mt-2 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2"><span class="mt-1 block text-sm text-slate-600 dark:text-neutral-300">Isi hanya jika memilih referensi URL. Video/audio/dokumen perlu file privat yang diupload sebelum kelas dapat diterbitkan.</span></label>
    <label class="academy-field block">Public preview<select name="is_preview" class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 dark:bg-neutral-800 dark:text-white"><option value="0" @selected(!$value('is_preview', $lesson?->is_preview ?? false))>No</option><option value="1" @selected($value('is_preview', $lesson?->is_preview ?? false))>Yes, reading only</option></select></label>
    <button class="btn bg-brand-500 text-white hover:bg-brand-600" type="submit">{{ $lesson ? 'Save lesson' : 'Add lesson' }}</button>
</form>
