@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Courses · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div><h1>Courses</h1><p>Kelola identitas, kurikulum, dan status editorial kelas.</p></div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->can('academy.courses.create'))
                    <a class="fs-button fs-button-primary" href="{{ route('backend.academy.courses.create') }}"><i class="ph ph-plus" aria-hidden="true"></i> New course</a>
                @endif
            </div>
        </header>
        <div class="fs-panel">
            <form class="fs-table-filter fs-refine" method="GET" action="{{ route('backend.academy.courses.index') }}" role="search" aria-label="Search courses">
                <div class="fs-form-field fs-filter-query">
                    <label for="course-search">Search</label>
                    <div class="fs-search">
                        <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                        <input id="course-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Search courses">
                    </div>
                </div>
                <div class="fs-form-field">
                    <label for="course-status">Status</label>
                    <select id="course-status" class="fs-select" name="status">
                        <option value="">All statuses</option>
                        @foreach ($labels as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="fs-filter-actions">
                    <button class="fs-button fs-button-primary" type="submit"><i class="ph ph-funnel" aria-hidden="true"></i> Apply filters</button>
                    @if ($search !== '' || $status !== '')
                        <a class="fs-text-link" href="{{ route('backend.academy.courses.index') }}">Reset</a>
                    @endif
                </div>
            </form>
            @if ($courses->isEmpty())
                <div class="fs-table-empty">
                    <h2>{{ $search !== '' || $status !== '' ? 'No matching courses' : 'No courses yet' }}</h2>
                    <p>{{ $search !== '' || $status !== '' ? 'Ubah kata pencarian atau status kelas.' : 'Kelas yang bisa kamu kelola akan tampil di sini.' }}</p>
                </div>
            @else
                <div class="fs-table-scroll" tabindex="0" role="region" aria-label="Course results">
                    <table class="fs-table fs-record-table" role="table">
                        <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Course</th><th scope="col" role="columnheader">Status</th><th scope="col" role="columnheader">Version</th><th scope="col" role="columnheader">Updated</th><th scope="col" role="columnheader">Actions</th></tr></thead>
                        <tbody role="rowgroup">
                            @foreach ($courses as $course)
                                <tr role="row">
                                    <th scope="row" role="rowheader"><span>{{ $course->latestVersion?->title ?? $course->slug }}</span><small>{{ $course->slug }}</small></th>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Status</span>@include('academy::backend.status', ['status' => $course->status === 'archived' ? 'archived' : $course->latestVersion?->workflow_status])</td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Version</span>{{ $course->latestVersion?->version ?? '—' }}</td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Updated</span><time datetime="{{ $course->updated_at?->toDateString() }}">{{ $course->updated_at?->format('d M Y') ?? '—' }}</time></td>
                                    <td role="cell" class="fs-record-action">@if ($course->latestVersion)<a class="fs-text-link" href="{{ route('backend.academy.courses.curriculum', $course->public_id) }}">Open editor <i class="ph ph-arrow-up-right" aria-hidden="true"></i></a>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        {{ $courses->links() }}
    </section>
@endcomponent
