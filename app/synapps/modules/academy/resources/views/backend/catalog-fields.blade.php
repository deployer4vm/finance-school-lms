@php($fieldValue = fn (string $field) => is_scalar($value = old($field, $version?->{$field})) ? $value : '')

<div class="fs-catalog-fields fs-form-stack">
    <h3 class="font-semibold">Catalog details</h3>
    <div class="fs-form-columns">
        <label class="academy-field">
            Category
            <input class="form-input" name="category" type="text" maxlength="120" value="{{ $fieldValue('category') }}">
        </label>
        <label class="academy-field">
            Difficulty
            <select class="form-input" name="difficulty">
                <option value="">Select difficulty</option>
                @foreach (\SynApps\Modules\Academy\Services\CatalogDetails::LEVELS as $value => $label)
                    <option value="{{ $value }}" @selected($fieldValue('difficulty') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="academy-field">
            Estimated duration (minutes)
            <input class="form-input" name="estimated_minutes" type="number" min="1" max="60000" value="{{ $fieldValue('estimated_minutes') }}">
        </label>
    </div>
    @foreach (\SynApps\Modules\Academy\Services\CatalogDetails::TEXT_SECTIONS as $field => $label)
        <label class="academy-field">
            {{ $label }}
            <textarea class="form-input" name="{{ $field }}" rows="2" maxlength="4000">{{ $fieldValue($field) }}</textarea>
        </label>
    @endforeach
</div>
