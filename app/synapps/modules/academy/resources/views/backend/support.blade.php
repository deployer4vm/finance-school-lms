@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Support Inbox · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading"><div><h1>Support Inbox</h1><p>Review requests and reply to learners.</p></div></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel space-y-4">
            <form class="fs-refine" method="GET" action="{{ route('backend.academy.support.index') }}">
                <label>Status<select class="mt-1 block rounded border px-2 py-1" name="status"><option value="">All statuses</option>
                    @foreach(\SynApps\Modules\Academy\Models\SupportTicket::STATUSES as $option)
                        <option value="{{ $option }}" @selected($status === $option)>{{ Str::headline($option) }}</option>
                    @endforeach
                </select></label>
                <button class="fs-button fs-button-outline" type="submit">Filter</button>
            </form>
            @forelse($tickets as $ticket)
                <details class="fs-panel fs-editor-panel space-y-3">
                    <summary>{{ $ticket->subject }} · {{ Str::headline($ticket->status) }}</summary>
                    <p>{{ $ticket->learner?->name ?? 'Learner' }} · {{ Str::headline($ticket->category) }}</p>
                    <p class="fs-reading">{{ $ticket->body }}</p>
                    @if($canUpdate)
                       <form method="POST" action="{{ route('backend.academy.support.update', $ticket->public_id) }}" class="space-y-3">
                            @csrf @method('PUT')
                            <label class="block">Status<select class="mt-1 block rounded border px-2 py-1" name="status">
                                @foreach(\SynApps\Modules\Academy\Models\SupportTicket::STATUSES as $option)
                                    <option value="{{ $option }}" @selected($ticket->status === $option)>{{ Str::headline($option) }}</option>
                                @endforeach
                            </select></label>
                            <label class="block">Reply<textarea class="mt-1 w-full rounded border px-2 py-1" name="reply" maxlength="5000" rows="4">{{ $ticket->reply }}</textarea></label>
                            <button class="fs-button fs-button-primary" type="submit">Save update</button>
                        </form>
                    @elseif($ticket->reply)
                        <p class="fs-reading">{{ $ticket->reply }}</p>
                    @endif
                </details>
            @empty
                <p>No support requests found.</p>
            @endforelse
            {{ $tickets->links() }}
        </div>
    </section>
@endcomponent
