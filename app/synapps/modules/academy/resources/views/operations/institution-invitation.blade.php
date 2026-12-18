@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Institution Invitation · Finance School')
    <section class="fs-page fs-section space-y-4">
        <a class="fs-text-link" href="{{ route('academy.institutions.index') }}">Back to My Institutions</a>
        <header class="fs-page-heading"><h1>Institution Invitation</h1><p>{{ $invitation->institution->name }}</p></header>
        @include('theme::partials.form-feedback')
        <section class="fs-panel fs-path-card space-y-4" aria-label="Invitation details">
            <dl class="grid gap-3 sm:grid-cols-3">
                <div><dt class="font-semibold">Status</dt><dd>{{ $invitation->statusLabel() }}</dd></div>
                <div><dt class="font-semibold">Cohort</dt><dd>{{ $invitation->cohort ?? '—' }}</dd></div>
                <div><dt class="font-semibold">Expires</dt><dd>{{ $invitation->expires_at->format('d M Y') }}</dd></div>
            </dl>
            @if($invitation->isPending())
                <form method="POST" action="{{ route('academy.institutions.invitation.accept', $invitation->public_id) }}">
                    @csrf
                    <button type="submit" class="fs-button fs-button-primary">Accept invitation</button>
                </form>
            @elseif($invitation->accepted_at)
                <a class="fs-text-link" href="{{ route('academy.institutions.report', $invitation->institution->slug) }}">View institution</a>
            @endif
        </section>
    </section>
@endcomponent
