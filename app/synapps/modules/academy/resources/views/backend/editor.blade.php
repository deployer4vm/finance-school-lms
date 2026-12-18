@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Course Details · Finance School')
    @php($editable = !$course || (in_array($course->status, ['draft', 'published']) && $version->isEditable()))
    <div class="academy-editor fs-workspace fs-details-editor">
        <nav class="fs-actions" aria-label="Course navigation">
            <a class="fs-text-link" href="{{ route('backend.academy.courses.index') }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back to courses</a>
        </nav>
        <header class="fs-admin-heading"><div><h1>{{ !$course ? 'New course' : 'Course Details' }}</h1><p>{{ $editable ? 'Isi identitas kelas sebelum mengatur kurikulum.' : 'Versi yang sudah terbit tersedia untuk dilihat.' }}</p></div></header>
        @if(session('status'))<p role="status" class="rounded-lg bg-green-50 p-4 text-green-800">{{ session('status') }}</p>@endif
        @if($errors->any())<div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800"><p>Draft belum disimpan. Periksa isian berikut:</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ $course ? route('backend.academy.courses.update', $course->public_id) : route('backend.academy.courses.store') }}" class="fs-panel fs-editor-panel fs-course-form">
            @csrf
            @if($course) @method('PUT') <input type="hidden" name="version_id" value="{{ $version->id }}"> @endif
            <fieldset @disabled(!$editable) class="fs-form-stack disabled:opacity-75">
                <div class="fs-form-columns">
                    <div class="fs-form-field"><label for="title">Course title</label><input required id="title" name="title" maxlength="255" value="{{ old('title', $version?->title) }}" @if($errors->has('title')) aria-invalid="true" @endif></div>
                    <div class="fs-form-field"><label for="slug">Course slug</label><input required id="slug" name="slug" maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug', $course?->slug) }}" aria-describedby="slug-help" @if($errors->has('slug')) aria-invalid="true" @endif><p id="slug-help" class="fs-form-hint">Gunakan huruf kecil, angka, dan tanda hubung.</p></div>
                </div>
                @include('academy::backend.rich-text', ['id' => 'overview', 'name' => 'overview', 'label' => 'Course overview', 'value' => old('overview', $version?->overview), 'html' => old('overview_html', $version?->overview_html), 'limit' => 10000, 'rows' => 6])
                @include('academy::backend.catalog-fields', ['version' => $version])
                @if($editable)
                    <div class="fs-form-actions"><button type="submit" class="fs-button fs-button-primary"><i class="ph ph-floppy-disk" aria-hidden="true"></i> Save draft</button></div>
                @endif
            </fieldset>
        </form>
    </div>
@endcomponent
