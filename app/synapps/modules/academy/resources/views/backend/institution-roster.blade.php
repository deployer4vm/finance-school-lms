@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Import Roster · Finance School')
    <section class="fs-workspace">
        <a class="fs-text-link" href="{{ route('backend.academy.institutions.index', ['edit' => $institution->slug]) }}">Back to institution</a>
        <header class="fs-admin-heading">
            <div><h1>Import Roster</h1><p>{{ $institution->name }}</p></div>
        </header>
        @include('theme::partials.form-feedback')

        <section class="fs-panel fs-editor-panel space-y-3" aria-labelledby="roster-upload-heading">
            <h2 id="roster-upload-heading">Upload CSV</h2>
            <p id="roster-file-help">Upload up to 200 rows. Use an <code>email</code> column and an optional <code>cohort</code> column.</p>
            <a class="fs-text-link" href="{{ route('backend.academy.institutions.roster.template', $institution->slug) }}">Download CSV template</a>
            <form method="POST" enctype="multipart/form-data" action="{{ route('backend.academy.institutions.roster.preview', $institution->slug) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-0">
                    <label for="roster-file">Roster file</label>
                    <input id="roster-file" name="roster_file" type="file" accept=".csv,text/csv" required aria-describedby="roster-file-help" class="mt-1 block w-full max-w-full rounded border p-1.5 text-sm">
                </div>
                <button type="submit" class="fs-button fs-button-primary">Preview import</button>
            </form>
        </section>

        @if($preview)
            <section class="fs-panel fs-editor-panel space-y-3" aria-labelledby="roster-preview-heading">
                <h2 id="roster-preview-heading">Import Preview</h2>
                <p>{{ $ready }} ready out of {{ count($preview['rows']) }} {{ Str::plural('row', count($preview['rows'])) }}. @if($invalid) Fix the invalid rows and upload the CSV again. @endif</p>
                <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Roster import preview">
                    <table class="fs-table">
                        <thead><tr><th scope="col">Row</th><th scope="col">Email</th><th scope="col">Cohort</th><th scope="col">Result</th></tr></thead>
                        <tbody>
                            @foreach($preview['rows'] as $row)
                                <tr>
                                    <td>{{ $row['row'] }}</td>
                                    <td class="break-all">{{ $row['email'] ?: '—' }}</td>
                                    <td class="break-words">{{ $row['cohort'] ?? '—' }}</td>
                                    <td>
                                        <strong>{{ ['ready' => 'Ready', 'member' => 'Existing member', 'pending' => 'Pending invitation', 'invalid' => 'Invalid'][$row['state']] }}</strong>
                                        @foreach($row['errors'] as $error)
                                            <div>{{ $error }}</div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if(!$invalid && $ready > 0)
                    <form method="POST" action="{{ route('backend.academy.institutions.roster.apply', $institution->slug) }}" class="flex flex-wrap items-center gap-x-5 gap-y-3">
                        @csrf
                        <input type="hidden" name="preview_token" value="{{ $preview['token'] }}">
                        <input type="hidden" name="send_email" value="0">
                        <label class="inline-flex items-center gap-2"><input name="send_email" value="1" type="checkbox"> Send invitation email</label>
                        <button type="submit" class="fs-button fs-button-primary">Create invitations</button>
                    </form>
                    <p class="text-sm">Invitations expire in {{ \SynApps\Modules\Academy\Models\InstitutionInvitation::VALID_DAYS }} days. Learners can accept them in My Institutions after verifying their email address.</p>
                @endif
            </section>
        @endif

        <section class="fs-panel fs-editor-panel space-y-3" aria-labelledby="roster-invitations-heading">
            <h2 id="roster-invitations-heading">Invitations</h2>
            <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Roster invitations">
                <table class="fs-table">
                    <thead><tr><th scope="col">Email</th><th scope="col">Cohort</th><th scope="col">Status</th><th scope="col">Expires</th><th scope="col">Email requested</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @forelse($invitations as $invitation)
                            <tr>
                                <td class="break-all">{{ $invitation->email }}</td>
                                <td class="break-words">{{ $invitation->cohort ?? '—' }}</td>
                                <td>{{ $invitation->statusLabel() }}</td>
                                <td class="whitespace-nowrap">{{ $invitation->expires_at->format('d M Y') }}</td>
                                <td class="whitespace-nowrap">{{ $invitation->email_requested_at?->format('d M Y') ?? '—' }}</td>
                                <td>
                                    @if($invitation->isPending())
                                        <form method="POST" action="{{ route('backend.academy.institutions.roster.revoke', [$institution->slug, $invitation->public_id]) }}">
                                            @csrf
                                            <button type="submit" class="fs-button fs-button-outline">Revoke invitation</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No invitations yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $invitations->links() }}
        </section>
    </section>
@endcomponent
