@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', $institution->name.' · Finance School')
    <section class="fs-page fs-section space-y-4">
        <a class="fs-text-link" href="{{ route('academy.institutions.index') }}">Back to institutions</a>
        <header class="fs-page-heading"><h1>{{ $institution->name }}</h1><p>{{ $manager ? 'Training Report' : 'My Assigned Courses' }}</p></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-table-scroll">
            <table class="fs-table">
                <thead><tr>@if($manager)<th scope="col">Learner</th><th scope="col">Cohort</th>@endif<th scope="col">Course</th><th scope="col">Due date</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @if($manager)<td>{{ $row->name }}</td><td>{{ $row->cohort ?? '—' }}</td>@endif
                            <td>{{ $row->title ?? $row->slug }} @if($row->course_status === 'published')<a class="fs-text-link ml-2" href="{{ route('academy.courses.show', $row->slug) }}">View course</a>@endif</td>
                            <td>{{ $row->due_date ?? '—' }}</td>
                            <td>{{ Str::headline($row->status ?? 'not_started') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $manager ? 5 : 3 }}">No assigned courses.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $rows->links() }}
    </section>
@endcomponent
