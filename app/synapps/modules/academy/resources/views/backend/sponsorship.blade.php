@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Sponsorship · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading">
            <div><h1>Sponsorship</h1><p>Configure sponsored course access and review allocations.</p></div>
            <a class="fs-button fs-button-outline" href="{{ route('academy.sponsorship.report') }}">Public report</a>
        </header>
        @include('theme::partials.form-feedback')
        <section class="fs-panel fs-editor-panel space-y-3">
            <header class="fs-admin-heading">
                <h2>Programs</h2>
                @if($program && $canEdit)<a class="fs-text-link" href="{{ route('backend.academy.sponsorship.index') }}">New program</a>@endif
            </header>
            <ul class="space-y-2">
                @forelse($programs as $item)
                    <li><a class="fs-text-link" href="{{ route('backend.academy.sponsorship.index', ['program' => $item->public_id]) }}">{{ $item->title }}</a> · {{ Str::headline($item->status) }}</li>
                @empty
                    <li>No sponsorship programs yet.</li>
                @endforelse
            </ul>
            {{ $programs->links() }}
        </section>
        @if($program || $canEdit)
            <section class="fs-panel fs-editor-panel space-y-3">
                <h2>{{ $program ? $program->title : 'New sponsorship program' }}</h2>
                <form method="POST" action="{{ $program ? route('backend.academy.sponsorship.update', $program->public_id) : route('backend.academy.sponsorship.store') }}">
                    @csrf
                    @if($program) @method('PUT') @endif
                    <fieldset @disabled(!$canEdit) class="grid gap-3 sm:grid-cols-2">
                        <label>Public program title<input class="mt-1 w-full rounded border px-2 py-1" required name="title" maxlength="160" value="{{ old('title', $program?->title) }}"></label>
                        <label>Internal sponsor reference<input class="mt-1 w-full rounded border px-2 py-1" name="sponsor_reference" maxlength="160" value="{{ old('sponsor_reference', $program?->sponsor_reference) }}"></label>
                        @if($program)
                            <div>Course<p>{{ $program->course->publishedVersion?->title ?? $program->course->slug }}</p></div>
                        @else
                            <label>Course<select class="mt-1 w-full rounded border px-2 py-1" required name="course_id">
                                <option value="">Select course</option>
                                @foreach($courses as $course)<option value="{{ $course->id }}" @selected((string) old('course_id') === (string) $course->id)>{{ $course->publishedVersion->title }}</option>@endforeach
                            </select></label>
                        @endif
                        <label>Capacity<input class="mt-1 w-full rounded border px-2 py-1" required type="number" min="1" max="10000" name="capacity" value="{{ old('capacity', $program?->capacity) }}"></label>
                        <label>Access days<input class="mt-1 w-full rounded border px-2 py-1" type="number" min="1" max="3650" name="access_days" value="{{ old('access_days', $program?->access_days) }}"></label>
                        <label>Status<select class="mt-1 w-full rounded border px-2 py-1" name="status">
                            @foreach(\SynApps\Modules\Academy\Models\SponsorshipProgram::STATUSES as $status)
                                <option value="{{ $status }}" @selected(old('status', $program?->status ?? 'draft') === $status)>{{ Str::headline($status) }}</option>
                            @endforeach
                        </select></label>
                        <label class="sm:col-span-2 flex items-center gap-2"><input type="hidden" name="show_public_report" value="0"><input type="checkbox" name="show_public_report" value="1" @checked(old('show_public_report', $program?->show_public_report))> Show aggregate counts in the public report</label>
                        @if($canEdit)<button class="fs-button fs-button-primary" type="submit">Save program</button>@endif
                    </fieldset>
                </form>
            </section>
        @endif
        @if($program)
            <section class="fs-panel fs-editor-panel space-y-3">
                <h2>Access Allocations</h2>
                @if($canEdit && $program->status === 'active')
                    <form action="{{ route('backend.academy.sponsorship.award', $program->public_id) }}" method="POST" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <label>Learner email<input class="mt-1 block rounded border px-2 py-1" required type="email" name="email" maxlength="255"></label>
                        <button class="fs-button fs-button-primary" type="submit">Award access</button>
                    </form>
                @endif
                <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Sponsorship awards">
                    <table class="fs-table">
                        <thead><tr><th scope="col">Learner</th><th scope="col">Award date</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                        <tbody>
                            @forelse($awards as $award)
                                <tr>
                                    <th scope="row">{{ $award->learner?->name ?? 'Learner' }}</th>
                                    <td>{{ $award->awarded_at->setTimezone('Asia/Jakarta')->format('d M Y') }}</td>
                                    <td>{{ $award->revoked_at ? 'Revoked' : ($award->ends_at?->lte(now()) ? 'Expired' : 'Active') }}</td>
                                    <td>
                                        @if($canEdit && !$award->revoked_at)
                                            <form action="{{ route('backend.academy.sponsorship.revoke', [$program->public_id, $award->id]) }}" method="POST">
                                                @csrf
                                                <button class="fs-button fs-button-outline" type="submit">Revoke access</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4">No learners awarded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $awards->links() }}
            </section>
        @endif
    </section>
@endcomponent
