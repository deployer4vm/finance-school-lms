@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'My E-books · Finance School')
    <section class="fs-page fs-section space-y-5">
        <header class="fs-page-heading flex flex-wrap justify-between gap-4">
            <div>
                <h1>My E-books</h1>
                <p>Buka kembali e-book yang sudah kamu beli atau simpan halaman bacanya.</p>
            </div>
            <a class="fs-button fs-button-outline self-start" href="{{ route('academy.resources.index', ['kind' => 'ebook']) }}">Browse e-books</a>
        </header>
        <div class="fs-panel divide-y">
            @forelse ($ebooks as $ebook)
                <article class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                    <div class="min-w-0 space-y-1">
                        <h2 class="text-lg font-semibold">
                            <a class="fs-text-link break-words" href="{{ route('academy.resources.show', $ebook->slug) }}">{{ $ebook->title }}</a>
                        </h2>
                        @if ($pages[$ebook->id] !== null)
                            <p class="text-sm">Saved page {{ $pages[$ebook->id] }}@if ($ebook->ebook_page_count) of {{ $ebook->ebook_page_count }}@endif</p>
                        @elseif ($ebook->acquired_at)
                            <p class="text-sm">Access activated</p>
                        @endif
                    </div>
                    @if ($available[$ebook->id])
                        <a class="fs-button fs-button-outline" href="{{ route('academy.resources.read', $ebook->slug) }}" aria-label="{{ ($pages[$ebook->id] === null ? 'Read e-book' : 'Resume reading').' · '.$ebook->title }}">
                            {{ $pages[$ebook->id] === null ? 'Read e-book' : 'Resume reading' }}
                        </a>
                    @else
                        <p class="text-sm">PDF unavailable</p>
                    @endif
                </article>
            @empty
                <div class="p-5">
                    <p>No e-books in your library yet.</p>
                </div>
            @endforelse
        </div>
        {{ $ebooks->links() }}
    </section>
@endcomponent
