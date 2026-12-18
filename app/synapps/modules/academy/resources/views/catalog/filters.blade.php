<div class="fs-catalog-field">
    <label for="catalog-category">Category</label>
    <div class="fs-search">
        <input id="catalog-category" name="category" maxlength="120" type="search" placeholder="Any category" value="{{ $filters['category'] ?? '' }}">
    </div>
</div>
<div class="fs-catalog-field">
    <label for="catalog-level">Level</label>
    <select id="catalog-level" name="difficulty">
        <option value="">Any level</option>
        @foreach(\SynApps\Modules\Academy\Services\CatalogDetails::LEVELS as $value => $label)
            <option value="{{ $value }}" @selected(($filters['difficulty'] ?? null) === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
