@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Learning Paths · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div><h1>Learning Paths</h1><p>Susun urutan kelas dan pantau pengajuan serta versi publikasi.</p></div>
            @if (auth()->user()->can('academy.courses.create'))
                <a class="fs-button fs-button-primary" href="{{ route('backend.academy.paths.create') }}"><i class="ph ph-plus" aria-hidden="true"></i> New learning path</a>
            @endif
        </header>
        <div class="fs-panel">
            <form class="fs-table-filter fs-refine" action="{{ route('backend.academy.paths.index') }}" role="search" aria-label="Search learning paths">
                <div class="fs-form-field fs-filter-query">
                    <label for="admin-path-search">Search</label>
                    <div class="fs-search">
                        <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                        <input id="admin-path-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Search learning paths">
                    </div>
                </div>
                <div class="fs-form-field">
                    <label for="path-review-filter">Status</label>
                    <select id="path-review-filter" class="fs-select" name="status">
                        <option value="">All statuses</option>
                        <option value="in_review" @selected($inReview)>In review</option>
                    </select>
                </div>
                <div class="fs-filter-actions">
                    <button class="fs-button fs-button-primary" type="submit"><i class="ph ph-funnel" aria-hidden="true"></i> Apply filters</button>
                    @if ($search !== '' || $inReview)<a class="fs-text-link" href="{{ route('backend.academy.paths.index') }}">Reset</a>@endif
                </div>
            </form>
            @if ($paths->isEmpty())
                <div class="fs-table-empty">
                    <h2>{{ $search !== '' || $inReview ? 'No matching paths' : 'No learning paths yet' }}</h2>
                </div>
            @else
                <div class="fs-table-scroll" tabindex="0" role="region" aria-label="Learning paths">
                    <table class="fs-table fs-record-table" role="table">
                        <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Learning path</th><th scope="col" role="columnheader">Status</th><th scope="col" role="columnheader">Published version</th><th scope="col" role="columnheader">Enrollments</th><th scope="col" role="columnheader">Actions</th></tr></thead>
                        <tbody role="rowgroup">
                            @foreach ($paths as $path)
                                <tr role="row">
                                    <th scope="row" role="rowheader"><span>{{ $path->latestVersion?->title ?? $path->slug }}</span><small>{{ $path->slug }}</small></th>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Status</span>@include('academy::backend.status', ['status' => $path->status === 'archived' ? 'archived' : $path->latestVersion?->editorialStatus()])</td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Published version</span>{{ $path->publishedVersion?->version ?? '—' }}</td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Enrollments</span>{{ $path->enrollments_count }}</td>
                                    <td role="cell" class="fs-record-action">@if ($path->latestVersion)<a class="fs-text-link" href="{{ route('backend.academy.paths.edit', $path->public_id) }}">{{ $inReview ? 'Open submission' : 'Open editor' }} <i class="ph ph-arrow-up-right" aria-hidden="true"></i></a>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        {{ $paths->links() }}
    </section>
@endcomponent
