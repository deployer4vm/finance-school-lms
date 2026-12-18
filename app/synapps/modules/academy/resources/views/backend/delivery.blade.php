@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Delivery Setup · Finance School')
    <section class="fs-workspace">
        <header class="fs-admin-heading"><div><h1>Delivery Setup</h1><p>Simpan penanggung jawab, referensi resource, dan keputusan implementasi.</p></div></header>
        @include('theme::partials.form-feedback')
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach($features as $feature => [$label, $description])
                @php($input = $inputs->get($feature))
                <details class="fs-panel fs-editor-panel space-y-3" id="{{ $feature }}" @if(old('feature') === $feature) open @endif>
                    <summary class="fs-section-summary">
                        <span>{{ $label }}</span>
                        <span class="fs-summary-actions">
                            <span class="fs-status">{{ $input?->status ?? 'Backlog' }}</span>
                            <i class="ph ph-caret-down" aria-hidden="true"></i>
                        </span>
                    </summary>
                    <p>{{ $description }}</p>
                    <form method="POST" action="{{ route('backend.academy.delivery.save', $feature) }}">
                        @csrf @method('PUT')
                        <fieldset @disabled(!$canEdit) class="space-y-3">
                            <input type="hidden" name="feature" value="{{ $feature }}">
                            <label class="block">Status<select name="status" class="mt-1 block rounded border px-2 py-1">
                                @foreach(\SynApps\Modules\Academy\Controllers\DeliverySetupController::STATUSES as $status)
                                    <option @selected(($input?->status ?? 'Backlog') === $status)>{{ $status }}</option>
                                @endforeach
                            </select></label>
                            <label class="block">Owner<input class="mt-1 w-full rounded border px-2 py-1" name="owner" maxlength="120" value="{{ $input?->owner }}"></label>
                            <label class="block">Resource reference<input class="mt-1 w-full rounded border px-2 py-1" name="reference" maxlength="1000" value="{{ $input?->reference }}"></label>
                            <label class="block">Implementation notes<textarea class="mt-1 w-full rounded border px-2 py-1" rows="4" name="notes" maxlength="10000">{{ $input?->notes }}</textarea></label>
                            @if($canEdit)<button class="fs-button fs-button-primary" type="submit">Save setup</button>@endif
                        </fieldset>
                    </form>
                </details>
            @endforeach
        </div>
    </section>
@endcomponent
