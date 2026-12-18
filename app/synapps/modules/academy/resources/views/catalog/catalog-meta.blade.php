@if (filled($version->category))
    <span>{{ $version->category }}</span>
@endif
@if ($level = \SynApps\Modules\Academy\Services\CatalogDetails::LEVELS[$version->difficulty] ?? null)
    <span>{{ $level }}</span>
@endif
@if ($version->estimated_minutes)
    <span>{{ number_format($version->estimated_minutes) }} min</span>
@endif
