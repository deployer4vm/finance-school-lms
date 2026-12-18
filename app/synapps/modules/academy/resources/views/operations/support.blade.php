@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Support · Finance School')
    <section class="fs-page fs-section space-y-5">
        <header class="fs-page-heading"><h1>Support</h1><p>Laporkan kendala belajar atau tanyakan status akses.</p></header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel fs-editor-panel">
            <form method="POST" action="{{ route('academy.support.store') }}" class="space-y-3">
                @csrf
                <label class="block">Category<select name="category" class="mt-1 block rounded border px-2 py-1">
                    @foreach(\SynApps\Modules\Academy\Models\SupportTicket::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ Str::headline($category) }}</option>
                    @endforeach
                </select></label>
                <label class="block">Subject<input class="mt-1 w-full rounded border px-2 py-1" name="subject" required maxlength="150" value="{{ old('subject') }}"></label>
                <label class="block">Message<textarea class="mt-1 w-full rounded border px-2 py-1" name="body" required maxlength="5000" rows="5">{{ old('body') }}</textarea></label>
                <button type="submit" class="fs-button fs-button-primary">Send request</button>
            </form>
        </div>
        <section class="space-y-3">
            <h2>My Requests</h2>
            @forelse($tickets as $ticket)
                <article class="fs-panel fs-editor-panel space-y-2">
                    <h3>{{ $ticket->subject }}</h3>
                    <p>{{ Str::headline($ticket->status) }} · {{ $ticket->created_at->format('d M Y') }}</p>
                    <p class="fs-reading">{{ $ticket->body }}</p>
                    @if($ticket->reply)<h4>Support Reply</h4><p class="fs-reading">{{ $ticket->reply }}</p>@endif
                </article>
            @empty
                <p>No support requests yet.</p>
            @endforelse
            {{ $tickets->links() }}
        </section>
    </section>
@endcomponent
