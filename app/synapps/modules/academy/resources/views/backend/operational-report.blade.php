@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Reports · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div><h1>Reports</h1><p>Enrollment, order, and support totals across the academy.</p></div>
            <a class="fs-button fs-button-outline" href="{{ route('backend.academy.report.export') }}">Export CSV</a>
        </header>
        <div class="fs-panel fs-table-scroll" role="region" tabindex="0" aria-label="Academy metrics">
            <table class="fs-table">
                <thead><tr><th scope="col">Metric</th><th scope="col">Count</th></tr></thead>
                <tbody>
                    @foreach($metrics as $label => $value)
                        <tr><th scope="row">{{ $label }}</th><td>{{ number_format($value) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endcomponent
