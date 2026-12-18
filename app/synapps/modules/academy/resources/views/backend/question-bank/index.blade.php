@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Question Bank · Finance School')

    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div>
                <a class="fs-text-link" href="{{ route('backend.academy.courses.index') }}">Back to courses</a>
                <h1>Question Bank</h1>
            </div>
            <a class="fs-button fs-button-primary" href="{{ route('backend.academy.question-bank.create') }}">
                <i class="ph ph-plus" aria-hidden="true"></i> New question
            </a>
        </header>

        <div class="fs-panel">
            <form class="fs-table-filter fs-refine" method="GET" action="{{ route('backend.academy.question-bank.index') }}" role="search" aria-label="Search Question Bank">
                <div class="fs-form-field fs-filter-query">
                    <label for="question-bank-search">Search</label>
                    <div class="fs-search">
                        <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                        <input id="question-bank-search" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Search questions">
                    </div>
                </div>
                <div class="fs-form-field">
                    <label for="question-bank-category">Category</label>
                    <select id="question-bank-category" name="category" class="fs-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="fs-form-field">
                    <label for="question-bank-status">Status</label>
                    <select id="question-bank-status" name="status" class="fs-select">
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="archived" @selected($status === 'archived')>Archived</option>
                    </select>
                </div>
                <div class="fs-filter-actions">
                    <button type="submit" class="fs-button fs-button-primary"><i class="ph ph-funnel" aria-hidden="true"></i> Apply filters</button>
                    @if (filled($filters['q'] ?? null) || filled($filters['category'] ?? null) || $status !== 'active')
                        <a class="fs-text-link" href="{{ route('backend.academy.question-bank.index') }}">Reset</a>
                    @endif
                </div>
            </form>

            @if ($questions->isEmpty())
                <div class="fs-table-empty"><p>No matching questions.</p></div>
            @else
                <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Question results">
                    <table class="fs-table fs-record-table" role="table">
                        <thead role="rowgroup">
                            <tr role="row"><th scope="col" role="columnheader">Question</th><th scope="col" role="columnheader">Category</th><th scope="col" role="columnheader">Visibility</th><th scope="col" role="columnheader">Actions</th></tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($questions as $item)
                                <tr role="row">
                                    <th scope="row" role="rowheader">{{ Str::limit($item->prompt, 180) }}</th>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Category</span>{{ $item->category ?? 'Uncategorized' }}</td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Visibility</span>{{ $item->visibility === 'shared' ? 'Shared' : 'Private' }}</td>
                                    <td role="cell" class="fs-record-action">
                                        @if ($isAdministrator || ($item->owner_id === $actor->id && $item->visibility === 'private'))
                                            <a class="fs-text-link" href="{{ route('backend.academy.question-bank.edit', $item->id) }}">Edit</a>
                                        @else
                                            <span aria-label="Read only">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($questions->hasPages())<div class="p-4">{{ $questions->links() }}</div>@endif
            @endif
        </div>
    </section>
@endcomponent
