@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Live Session Roster · Finance School')
    <section class="fs-workspace">
        <a class="fs-text-link" href="{{ route('backend.academy.resources.index', ['edit' => $session->slug]) }}#resource-editor">Back to live session settings</a>
        <header class="fs-admin-heading">
            <div>
                <h1>{{ $session->title }}</h1>
                <p>Live Session Roster</p>
            </div>
            @if ($canEdit)
                <a class="fs-button fs-button-outline" href="{{ route('backend.academy.resources.roster.export', ['slug' => $session->slug, 'attendance' => $filter]) }}">Export CSV</a>
            @endif
        </header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel flex flex-wrap items-center justify-between gap-4 p-4">
            <div class="space-y-1">
                <strong>{{ $session->liveRoomState() }}</strong>
                @if ($session->starts_at && $session->ends_at)
                    <p>{{ $session->starts_at->format('d M Y H:i T') }} to {{ $session->ends_at->format('d M Y H:i T') }}</p>
                @endif
            </div>
            @if ($canEdit && $session->status === 'published' && $session->host_required && $session->liveJoinWindowOpen())
                @php($roomAction = $session->liveRoomOpen() ? 'close' : 'open')
                <form action="{{ route('backend.academy.resources.room', [$session->slug, $roomAction]) }}" method="POST">
                    @csrf
                    <button class="fs-button {{ $roomAction === 'open' ? 'fs-button-primary' : 'fs-button-outline' }}" type="submit">
                        {{ $roomAction === 'open' ? 'Open room' : 'Close room' }}
                    </button>
                </form>
            @endif
        </div>

        <div class="fs-panel overflow-hidden">
            <div class="flex flex-wrap items-end justify-between gap-4 p-4">
                <div class="space-y-1">
                    <h2 class="text-lg font-semibold">Attendance</h2>
                    <p>{{ $summary->sum() }} registered · {{ $summary['present'] ?? 0 }} present · {{ $summary[''] ?? 0 }} unmarked</p>
                    <p class="text-sm">First join records when a participant opened the meeting link.</p>
                </div>
                <form action="{{ route('backend.academy.resources.roster', $session->slug) }}" method="GET" class="fs-refine">
                    <div>
                        <label for="attendance-filter" class="block text-sm font-medium">Attendance status</label>
                        <select id="attendance-filter" class="fs-select mt-1" name="attendance">
                            <option value="">All statuses</option>
                            @foreach (['unmarked' => 'Unmarked', ...$labels] as $value => $label)
                                <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="fs-button fs-button-outline" type="submit">Filter</button>
                </form>
            </div>
            @php($canMark = $canEdit && $session->starts_at?->lte(now()))
            <div class="fs-table-scroll" role="region" tabindex="0" aria-label="Session attendance">
                <table class="fs-table">
                    <thead><tr>
                        <th scope="col">Participant</th>
                        <th scope="col">Registered at</th>
                        <th scope="col">First join</th>
                        <th scope="col">Attendance</th>
                        @if ($canMark)<th scope="col">Actions</th>@endif
                    </tr></thead>
                    <tbody>
                    @forelse ($registrations as $registration)
                        <tr>
                            <th scope="row">{{ $registration->user?->name ?? 'Former participant' }}<small>{{ $registration->user?->email }}</small></th>
                            <td>{{ $registration->registered_at->format('d M H:i T') }}</td>
                            <td>{{ $registration->first_join_at?->format('d M H:i T') ?? 'No join recorded' }}</td>
                            <td>{{ $registration->attendanceLabel() }}</td>
                            @if ($canMark)
                                <td>
                                    <form action="{{ route('backend.academy.resources.roster.mark', [$session->slug, $registration->id]) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="min-w-28">
                                            <select aria-label="Attendance for {{ $registration->user?->name ?? 'participant' }}" name="attendance" class="fs-select">
                                                @foreach (['unmarked' => 'Unmarked', ...$labels] as $value => $label)
                                                    <option value="{{ $value }}" @selected(($registration->attendance_status ?? 'unmarked') === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button class="fs-button fs-button-outline" type="submit">Save</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canMark ? 5 : 4 }}">No registrations found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($registrations->hasPages())<div class="p-4">{{ $registrations->links() }}</div>@endif
        </div>
    </section>
@endcomponent
