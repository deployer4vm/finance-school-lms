@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Notifications · Finance School')
    <section class="fs-page fs-section space-y-5">
        <a class="fs-text-link" href="{{ route('academy.learning.index') }}">Back to My Learning</a>
        <header class="fs-page-heading">
            <h1>Notifications</h1>
            <p>Lihat hasil review, penyelesaian kelas, dan pengingat sesi live.</p>
        </header>
        @include('theme::partials.form-feedback')
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_300px]">
            <div class="fs-panel min-w-0">
                @if ($enabled)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <nav aria-label="Notification filters" class="flex flex-wrap items-center gap-2">
                            <a class="fs-button {{ $filter === 'all' ? 'fs-button-primary' : 'fs-button-outline' }}" href="{{ route('academy.notifications.index') }}"
                               @if ($filter === 'all') aria-current="page" @endif>All</a>
                            <a class="fs-button {{ $filter === 'unread' ? 'fs-button-primary' : 'fs-button-outline' }}" href="{{ route('academy.notifications.index', ['filter' => 'unread']) }}"
                               @if ($filter === 'unread') aria-current="page" @endif>Unread ({{ $unread }})</a>
                        </nav>
                        @if ($unread > 0)
                            <form action="{{ route('academy.notifications.mark-all') }}" method="POST">
                                @csrf
                                <button class="fs-button fs-button-outline" type="submit">Mark all as read</button>
                            </form>
                        @endif
                    </div>
                    <ul class="divide-y border-t">
                        @forelse ($items as $item)
                            <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                                <div class="min-w-0 space-y-1">
                                    <h2 class="font-semibold">{{ __($item->data['title'] ?? 'Notification', $item->data['params'] ?? []) }}</h2>
                                    @if (! empty($item->data['message']))
                                        <p class="break-words">{{ __($item->data['message'], $item->data['params'] ?? []) }}</p>
                                    @endif
                                    <p class="text-sm">
                                        <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('d M Y H:i T') }}</time>
                                        @if ($item->unread()) · <strong>Unread</strong>@endif
                                    </p>
                                </div>
                                @if ($item->unread() || ! empty($item->data['url']))
                                    <form action="{{ route('academy.notifications.open', $item->id) }}" method="POST">
                                        @csrf
                                        <button class="fs-button fs-button-outline" type="submit">{{ empty($item->data['url']) ? 'Mark as read' : 'Open' }}</button>
                                    </form>
                                @endif
                            </li>
                        @empty
                            <li class="p-4">{{ $filter === 'unread' ? 'No unread notifications.' : 'No notifications yet.' }}</li>
                        @endforelse
                    </ul>
                    @if ($items->hasPages())<div class="p-4">{{ $items->links() }}</div>@endif
                @else
                    <p class="p-4">Notifications are currently unavailable.</p>
                @endif
            </div>
            <aside class="fs-panel space-y-3 p-4" aria-labelledby="notification-preferences">
                <h2 id="notification-preferences" class="text-lg font-semibold">Preferences</h2>
                <form action="{{ route('academy.notifications.preferences') }}" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="live_reminders" value="0">
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1" name="live_reminders" value="1" @checked((bool) old('live_reminders', $liveReminders)) aria-describedby="live-reminder-hint">
                        <span>Live session reminders</span>
                    </label>
                    <p id="live-reminder-hint" class="text-sm">Receive an in-app reminder within one hour of a session you registered for.</p>
                    <button class="fs-button fs-button-primary" type="submit">Save preferences</button>
                </form>
            </aside>
        </div>
    </section>
@endcomponent
