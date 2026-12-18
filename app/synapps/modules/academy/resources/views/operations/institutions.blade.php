@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'My Institutions · Finance School')
    <section class="fs-page fs-section space-y-4">
        <a class="fs-text-link" href="{{ route('academy.learning.index') }}">My Learning</a>
        <header class="fs-page-heading"><h1>My Institutions</h1><p>Lihat penugasan kelas dan tenggat dari institusimu.</p></header>
        @include('theme::partials.form-feedback')
        @if($invitations?->isNotEmpty())
            <section class="fs-panel fs-path-card space-y-3">
                <h2>Pending Invitations</h2>
                <ul class="space-y-3">
                    @foreach($invitations as $invitation)
                        <li class="flex flex-wrap items-center justify-between gap-2">
                            <span>{{ $invitation->institution->name }} @if($invitation->cohort) · {{ $invitation->cohort }} @endif</span>
                            <a class="fs-text-link" href="{{ route('academy.institutions.invitation.show', $invitation->public_id) }}">View invitation</a>
                        </li>
                    @endforeach
                </ul>
                {{ $invitations->links() }}
            </section>
        @endif
        <div class="fs-course-grid">
            @forelse($institutions as $institution)
                <article class="fs-panel fs-path-card space-y-3">
                    <h2>{{ $institution->name }}</h2>
                    <a class="fs-text-link" href="{{ route('academy.institutions.report', $institution->slug) }}">View institution</a>
                </article>
            @empty
                <div class="fs-empty"><h2>No institutions yet</h2></div>
            @endforelse
        </div>
        {{ $institutions->links() }}
    </section>
@endcomponent
