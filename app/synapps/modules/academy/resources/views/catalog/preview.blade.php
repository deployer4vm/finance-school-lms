@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', $lesson->title.' · Finance School')
    <article class="fs-page fs-preview">
        <a class="fs-text-link" href="{{ route('academy.courses.show', $course->slug) }}"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back to course</a>
        <header class="fs-page-heading">
            <p class="fs-kicker">Lesson Preview</p>
            <h1>{{ $lesson->title }}</h1>
            <p>{{ $version->title }} <span aria-hidden="true">·</span> {{ $lesson->module->title }}</p>
        </header>
        <div class="fs-panel fs-reading-panel">@include('academy::formatted-content', ['text' => $lesson->body, 'html' => $lesson->body_html])</div>
        <footer class="fs-preview-footer">
            <p>Lihat silabus untuk menemukan materi lain di kelas ini.</p>
            <a class="fs-button fs-button-primary" href="{{ route('academy.courses.show', $course->slug) }}">View course <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
        </footer>
    </article>
@endcomponent
