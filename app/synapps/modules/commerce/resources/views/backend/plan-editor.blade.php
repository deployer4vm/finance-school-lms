@php($selectedCourses = array_map('strval', $retryPlan ? array_filter((array) old('courses', []), 'is_scalar') : ($editPlan?->courses->modelKeys() ?? [])))
<section class="fs-commerce-plan-editor" id="plan-editor" aria-labelledby="plan-editor-title">
    <h3 id="plan-editor-title">{{ $editPlan ? 'Edit plan' : 'Create a plan' }}</h3>

    <form action="{{ route('backend.commerce.plans.store') }}" method="POST" class="fs-commerce-form">
        @csrf
        @if($editPlan)<input type="hidden" name="edit_slug" value="{{ $editPlan->slug }}">@endif
        <div class="fs-commerce-fields">
            <div class="fs-commerce-field fs-commerce-field-wide">
                <label for="plan-name">Plan name</label>
                <input id="plan-name" class="form-input" name="name" required maxlength="150" value="{{ $retryPlan ? ($oldFields['name'] ?? null) : $editPlan?->name }}" @if($retryPlan && $errors->has('name')) aria-invalid="true" @endif>
            </div>
            <div class="fs-commerce-field">
                <label for="plan-slug">Slug</label>
                <input id="plan-slug" class="form-input" name="slug" required maxlength="100" @readonly($editPlan) value="{{ $editPlan ? $editPlan->slug : ($retryPlan ? ($oldFields['slug'] ?? null) : null) }}" @if($editPlan) aria-describedby="plan-slug-help" @endif @if($retryPlan && $errors->has('slug')) aria-invalid="true" @endif>
                @if($editPlan)<small id="plan-slug-help">The slug is fixed after creation.</small>@endif
            </div>
            <div class="fs-commerce-field">
                <label for="plan-status">Status</label>
                <select id="plan-status" class="form-input" name="status" @if($retryPlan && $errors->has('status')) aria-invalid="true" @endif>
                    @foreach(['draft', 'published', 'archived'] as $status)
                        <option value="{{ $status }}" @selected(($retryPlan ? ($oldFields['status'] ?? null) : ($editPlan?->status ?? 'draft')) === $status)>{{ Str::headline($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fs-commerce-field">
                <label for="plan-price">Price (IDR)</label>
                <input id="plan-price" class="form-input" type="number" name="price" required min="1" max="1000000000" value="{{ $retryPlan ? ($oldFields['price'] ?? null) : ($editPlan?->amount_minor !== null ? intdiv($editPlan->amount_minor, 100) : null) }}" @if($retryPlan && $errors->has('price')) aria-invalid="true" @endif>
            </div>
            <div class="fs-commerce-field">
                <label for="plan-period">Access period (days)</label>
                <input id="plan-period" class="form-input" type="number" name="period_days" required min="1" max="3650" value="{{ $retryPlan ? ($oldFields['period_days'] ?? null) : $editPlan?->period_days }}" @if($retryPlan && $errors->has('period_days')) aria-invalid="true" @endif>
            </div>
        </div>

        <fieldset class="fs-commerce-options" aria-describedby="plan-courses-help">
            <legend>Included Courses</legend>
            @if($courses->isNotEmpty())
                <p id="plan-courses-help">Select at least one published course.</p>
                <ul class="fs-commerce-checklist">
                    @foreach($courses as $course)
                        <li>
                            <label class="fs-commerce-check">
                                <input type="checkbox" name="courses[]" value="{{ $course->id }}" @checked(in_array((string) $course->id, $selectedCourses, true))>
                                <span>{{ $course->publishedVersion->title }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @else
                <p id="plan-courses-help">Publish a course before saving a plan.</p>
            @endif
        </fieldset>
        <footer class="fs-commerce-actions">
            @if($editPlan)<a class="fs-button fs-button-outline" href="{{ route('backend.commerce.offers.index') }}#plans">Cancel edit</a>@endif
            <button type="submit" class="fs-button fs-button-primary" @disabled($courses->isEmpty())>Save plan</button>
        </footer>
    </form>
</section>
