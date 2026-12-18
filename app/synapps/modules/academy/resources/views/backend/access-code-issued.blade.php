@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Access Code Issued · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div><h1>Access code issued</h1><p>{{ $course->latestVersion?->title ?? $course->slug }} · {{ $code->label }}</p></div>
        </header>
        <div class="fs-panel fs-editor-panel max-w-2xl space-y-3">
            <p>Copy this code for the learner. It is shown only here.</p>
            <output id="issued-access-code" class="block select-all break-all font-mono text-lg font-semibold">{{ $secret }}</output>
            <p class="text-sm">
                Redeem by <time datetime="{{ $code->expires_at->toAtomString() }}">{{ $code->expires_at->format('d M Y H:i') }} UTC</time>.
                The learner receives {{ $code->access_days }} {{ Str::plural('day', $code->access_days) }} of access.
            </p>
            <a class="fs-button fs-button-outline" href="{{ route('backend.academy.courses.access-codes.index', $course->public_id) }}">Back to Access Codes</a>
        </div>
    </section>
@endcomponent
