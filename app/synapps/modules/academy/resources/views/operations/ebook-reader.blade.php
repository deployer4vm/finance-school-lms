@component(theme_service()->resolveThemeLayout('frontend'))
    @php($isPreview = $isPreview ?? false)
    @slot('title', $resource->title.($isPreview ? ' · E-book Preview' : ' · E-book Reader').' · Finance School')
    <section class="fs-page fs-section space-y-4">
        <a class="fs-text-link" href="{{ route('academy.resources.show', $resource->slug) }}">Back to e-book details</a>
        <header class="fs-page-heading">
            <h1>{{ $resource->title }}</h1>
            @if ($isPreview)<p>E-book preview</p>@endif
        </header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel flex flex-wrap items-center justify-between gap-4 p-4">
            @if ($isPreview)
                <a class="fs-text-link" href="{{ $document }}" target="_blank" rel="noopener noreferrer">Open preview in new tab</a>
                @if ($canPurchase)
                    <a class="fs-button fs-button-primary" href="{{ route('commerce.checkout.preview', ['ebook', $resource->slug]) }}">
                        {{ auth()->check() ? 'Buy e-book' : 'Sign in to purchase' }}
                    </a>
                @endif
            @elseif ($canSave)
                <form method="POST" action="{{ route('academy.resources.position', $resource->slug) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <input type="hidden" name="edition" value="{{ $resource->ebookEdition() }}">
                    <div class="space-y-1">
                        <label for="reading-page" class="block text-sm font-medium">Reading position</label>
                        <div class="flex items-center gap-2">
                            <input id="reading-page" type="number" name="page" min="1" max="{{ $resource->ebook_page_count ?? \SynApps\Modules\Academy\Models\AcademyResource::MAX_EBOOK_PAGES }}"
                                   inputmode="numeric" required value="{{ old('page', $page) }}" class="w-20 rounded border px-3 py-2"
                                   @if ($resource->ebook_page_count) aria-describedby="reading-page-count" @endif>
                            @if ($resource->ebook_page_count)<span id="reading-page-count" class="whitespace-nowrap">of {{ $resource->ebook_page_count }}</span>@endif
                        </div>
                    </div>
                    <button type="submit" class="fs-button fs-button-primary">Save page</button>
                </form>
            @elseif (! auth()->check())
                <a class="fs-text-link" href="{{ route('auth.login') }}">Sign in to save your page</a>
            @endif
            @unless ($isPreview)
            <div class="flex flex-wrap items-center gap-3">
                <a class="fs-button fs-button-outline" href="{{ $document }}" target="_blank" rel="noopener noreferrer">Open PDF in new tab</a>
                @if ($resource->allowsDownload())
                    <a class="fs-text-link" href="{{ route('academy.resources.download', $resource->slug) }}">Download PDF</a>
                @endif
            </div>
            @endunless
        </div>
        <iframe class="h-[65dvh] min-h-80 w-full rounded-lg border sm:h-[74dvh]" src="{{ $document }}"
                title="{{ $resource->title }} PDF"></iframe>
    </section>
@endcomponent
