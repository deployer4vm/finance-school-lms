@foreach (\SynApps\Modules\Academy\Services\CatalogDetails::TEXT_SECTIONS as $field => $label)
    @if (filled($version->{$field}))
        <section class="fs-module">
            <h2 class="mb-2 font-semibold">{{ $label }}</h2>
            <div class="fs-reading">{{ $version->{$field} }}</div>
        </section>
    @endif
@endforeach
