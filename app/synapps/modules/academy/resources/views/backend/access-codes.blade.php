@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Access Codes · Finance School')
    <section class="fs-workspace">
        <a class="fs-text-link" href="{{ route('backend.academy.courses.curriculum', $course->public_id) }}">Back to curriculum</a>
        <header class="fs-admin-heading">
            <div><h1>Access Codes</h1><p>{{ $course->latestVersion?->title ?? $course->slug }}</p></div>
        </header>
        @include('theme::partials.form-feedback')

        @if ($canIssue)
            <section class="fs-panel fs-editor-panel space-y-3" aria-labelledby="issue-access-code">
                <h2 class="text-lg font-semibold" id="issue-access-code">Issue a single-use code</h2>
                <form method="POST" action="{{ route('backend.academy.courses.access-codes.store', $course->public_id) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <label class="block flex-1">Label
                        <input name="label" maxlength="100" value="{{ old('label') }}" required class="fs-select mt-1 block w-full">
                    </label>
                    <label class="block">Days to redeem
                        <input name="redeem_days" type="number" min="1" max="365" value="{{ old('redeem_days', 7) }}" required class="fs-select mt-1 block w-32">
                    </label>
                    <label class="block">Days of access
                        <input name="access_days" type="number" min="1" max="3650" value="{{ old('access_days', 30) }}" required class="fs-select mt-1 block w-32">
                    </label>
                    <button type="submit" class="fs-button fs-button-primary">Issue code</button>
                </form>
                <p class="text-sm">The access period starts when a learner redeems the code.</p>
            </section>
        @else
            <p>Publish this course to issue access codes.</p>
        @endif

        <section class="fs-panel" aria-labelledby="issued-codes">
            <h2 class="fs-editor-panel text-lg font-semibold" id="issued-codes">Issued codes</h2>
            @if ($codes->isEmpty())
                <div class="fs-table-empty"><p>No access codes have been issued.</p></div>
            @else
                <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Issued access codes">
                    <table class="fs-table fs-record-table" role="table">
                        <thead role="rowgroup">
                            <tr role="row"><th scope="col" role="columnheader">Label</th><th scope="col" role="columnheader">Status</th><th scope="col" role="columnheader">Redeem by (UTC)</th><th scope="col" role="columnheader">Access ends (UTC)</th><th scope="col" role="columnheader">Actions</th></tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($codes as $code)
                                <tr role="row">
                                    <th scope="row" role="rowheader">{{ $code->label }} <small>#{{ $code->id }} · {{ $code->access_days }} {{ Str::plural('day', $code->access_days) }} of access</small></th>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Status</span><span class="fs-status">{{ $code->status() }}</span></td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Redeem by (UTC)</span><time datetime="{{ $code->expires_at->toAtomString() }}">{{ $code->expires_at->format('d M Y H:i') }}</time></td>
                                    <td role="cell"><span class="fs-record-label" aria-hidden="true">Access ends (UTC)</span>{{ $code->entitlement?->expires_at?->format('d M Y H:i') ?? '—' }}</td>
                                    <td role="cell" class="fs-record-action">
                                        @if ($code->status() === 'Ready' || ($code->status() === 'Redeemed' && $code->entitlement?->expires_at?->isFuture()))
                                            <details>
                                                <summary class="fs-text-link cursor-pointer">Revoke code</summary>
                                                <form method="POST" action="{{ route('backend.academy.courses.access-codes.revoke', [$course->public_id, $code->id]) }}" class="mt-2 space-y-2">
                                                    @csrf
                                                    <p class="text-sm">This also ends any access granted by this code.</p>
                                                    <button type="submit" class="fs-button fs-button-outline">Confirm revocation</button>
                                                </form>
                                            </details>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        {{ $codes->links() }}
    </section>
@endcomponent
