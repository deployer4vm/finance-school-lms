<form action="{{ route('backend.commerce.offers.store') }}" method="POST" class="fs-commerce-offer-editor">
    @csrf
    <input type="hidden" name="kind" value="{{ $kind }}">
    <input type="hidden" name="target" value="{{ $product->id }}">
    <fieldset @disabled(!$canEdit) class="fs-commerce-form">
        <legend class="sr-only">Offer for {{ $product->publishedVersion->title }}</legend>
        <div class="fs-commerce-fields">
            <div class="fs-commerce-field">
                <label for="{{ $offerId }}-price">Price (IDR)</label>
                <input id="{{ $offerId }}-price" class="form-input" type="number" name="price" min="0" max="1000000000" required value="{{ $retryRow ? ($oldFields['price'] ?? null) : intdiv($offer?->amount_minor ?? 0, 100) }}" aria-describedby="{{ $offerId }}-price-help" @if($retryRow && $errors->has('price')) aria-invalid="true" @endif>
                <small id="{{ $offerId }}-price-help">Enter 0 for free access.</small>
            </div>
            <div class="fs-commerce-field">
                <label for="{{ $offerId }}-access">Access period (days)</label>
                <input id="{{ $offerId }}-access" class="form-input" type="number" name="access_days" min="1" max="3650" value="{{ $retryRow ? ($oldFields['access_days'] ?? null) : $offer?->access_days }}" aria-describedby="{{ $offerId }}-access-help" @if($retryRow && $errors->has('access_days')) aria-invalid="true" @endif>
                <small id="{{ $offerId }}-access-help">Leave blank for ongoing access.</small>
            </div>
            <div class="fs-commerce-field">
                <label for="{{ $offerId }}-status">Status</label>
                <select id="{{ $offerId }}-status" class="form-input" name="published" @if($retryRow && $errors->has('published')) aria-invalid="true" @endif>
                    <option value="0">Draft</option>
                    <option value="1" @selected($retryRow ? (string) ($oldFields['published'] ?? '') === '1' : $offer?->is_published)>Published</option>
                </select>
            </div>
        </div>

        @if($kind === 'course')
            <fieldset class="fs-commerce-options">
                <legend>Free Enrollment</legend>
                <p>Set a capacity or deadline for free courses. Both are optional.</p>
                <div class="fs-commerce-fields">
                    <div class="fs-commerce-field">
                        <label for="{{ $offerId }}-limit">Capacity</label>
                        <input id="{{ $offerId }}-limit" class="form-input" type="number" name="free_enrollment_limit" min="1" max="1000000" value="{{ $retryRow ? ($oldFields['free_enrollment_limit'] ?? null) : $offer?->free_enrollment_limit }}" @if($retryRow && $errors->has('free_enrollment_limit')) aria-invalid="true" @endif>
                    </div>
                    <div class="fs-commerce-field">
                        <label for="{{ $offerId }}-deadline">Deadline (WIB)</label>
                        <input id="{{ $offerId }}-deadline" class="form-input" type="datetime-local" name="free_enrollment_closes_at" value="{{ $retryRow ? ($oldFields['free_enrollment_closes_at'] ?? null) : $offer?->free_enrollment_closes_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}" @if($retryRow && $errors->has('free_enrollment_closes_at')) aria-invalid="true" @endif>
                    </div>
                </div>
            </fieldset>
        @endif

        @if($canEdit)
            <footer class="fs-commerce-actions">
                <button type="submit" class="fs-button fs-button-primary">Save offer</button>
            </footer>
        @endif
    </fieldset>
</form>
