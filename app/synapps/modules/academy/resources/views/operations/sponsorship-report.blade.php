@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Sponsorship Report · Finance School')
    <section class="fs-page fs-section space-y-4">
        <a class="fs-text-link" href="{{ route('academy.resources.index') }}">Resources</a>
        <header class="fs-page-heading"><h1>Sponsorship Report</h1><p>Ringkasan alokasi akses belajar dari program sponsor yang dipublikasikan.</p></header>
        <div class="fs-panel fs-table-scroll">
            <table class="fs-table">
                <thead><tr><th scope="col">Program</th><th scope="col">Status</th><th scope="col">Learners awarded</th><th scope="col">Learners with revoked access</th></tr></thead>
                <tbody>
                    @forelse($programs as $program)
                        <tr><th scope="row">{{ $program->title }}</th><td>{{ Str::headline($program->status) }}</td><td>{{ $program->awards_count }}</td><td>{{ $program->revoked_count }}</td></tr>
                    @empty
                        <tr><td colspan="4">No sponsorship reports published yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $programs->links() }}
    </section>
@endcomponent
