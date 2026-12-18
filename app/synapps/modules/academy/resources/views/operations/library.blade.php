@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Resources · Finance School')
    <section class="fs-page fs-section space-y-5">
        <header class="fs-page-heading"><h1>Resources</h1><p>Panduan belajar, e-book, dan jadwal kegiatan Finance School.</p></header>
        <div class="flex flex-wrap items-center gap-3">
            <form action="{{ route('academy.resources.index') }}" method="GET" class="flex flex-wrap items-end gap-2">
                <label>Type<select name="kind" class="mt-1 block rounded border px-2 py-1">
                    <option value="">All resources</option>
                    @foreach(\SynApps\Modules\Academy\Models\AcademyResource::KINDS as $key => $kindLabel)
                        <option value="{{ $key }}" @selected($key === $kind)>{{ $kindLabel }}</option>
                    @endforeach
                </select></label>
                <button class="fs-button fs-button-outline" type="submit">Filter</button>
            </form>
            <a class="fs-text-link" href="{{ auth()->check() ? route('academy.support.index') : route('auth.login') }}">Contact support</a>
            <a class="fs-text-link" href="{{ route('academy.sponsorship.report') }}">Sponsorship Report</a>
            @auth<a class="fs-button fs-button-outline" href="{{ route('academy.resources.my-ebooks') }}">My E-books</a>@endauth
        </div>
        <div class="fs-course-grid">
            @forelse($resources as $resource)
                <article class="fs-panel fs-path-card space-y-2">
                    <p class="fs-kicker">{{ \SynApps\Modules\Academy\Models\AcademyResource::KINDS[$resource->kind] }}</p>
                    <h2>{{ $resource->title }}</h2>
                    @if($resource->summary)<p>{{ $resource->summary }}</p>@endif
                    @if($resource->starts_at)<p>{{ $resource->starts_at->format('d M Y H:i T') }}</p>@endif
                    @if ($resource->ebook_price_minor !== null)
                        <p>{{ \SynApps\Modules\Commerce\Services\CurrencyAmount::idr($resource->ebook_price_minor) }}</p>
                    @elseif ($resource->access_course_id)
                        <p>Course access required</p>
                    @endif
                    <a class="fs-text-link" href="{{ route('academy.resources.show', $resource->slug) }}">View resource</a>
                </article>
            @empty
                <div class="fs-empty"><h2>No resources yet</h2><p>Panduan dan jadwal akan muncul di sini setelah dipublikasikan.</p></div>
            @endforelse
        </div>
        {{ $resources->links() }}
    </section>
@endcomponent
