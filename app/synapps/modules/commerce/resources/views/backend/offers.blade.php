@component(theme_service()->resolveThemeLayout('app'))
    @slot('title', 'Offers and Plans · Finance School')
    @use('SynApps\Modules\Commerce\Services\CurrencyAmount')
    @php
        $oldFields = array_filter(session()->getOldInput(), 'is_scalar');
        $courseOffers = $offers->whereNotNull('course_id')->keyBy('course_id');
        $pathOffers = $offers->whereNotNull('learning_path_id')->keyBy('learning_path_id');
        $retryOffer = $errors->any() && old('kind') !== null;
        $retryPlan = $errors->any() && ! $retryOffer;
    @endphp
    <section class="fs-workspace fs-commerce-workspace">
        <header class="fs-admin-heading">
            <div>
                <h1>Offers and Plans</h1>
                <p>Manage prices and access for courses, learning paths, and subscriptions.</p>
            </div>
        </header>

        <nav class="fs-editor-nav fs-commerce-jump" aria-label="On this page">
            <a href="#offers">Offers</a>
            <a href="#plans">Subscription Plans</a>
        </nav>
        @include('theme::partials.form-feedback')

        <div class="fs-commerce-layout">
            <section class="fs-panel fs-commerce-panel" id="offers" aria-labelledby="offers-title">
                <header class="fs-admin-panel-heading">
                    <h2 id="offers-title">Offers</h2>
                </header>
                @if($courses->isEmpty() && $paths->isEmpty())
                    <p class="fs-table-empty">Publish a course or learning path to configure its offer.</p>
                @else
                    @foreach(['course' => $courses, 'path' => $paths] as $kind => $products)
                        <section class="fs-commerce-group" aria-labelledby="offers-{{ $kind }}">
                            <h3 id="offers-{{ $kind }}">{{ $kind === 'course' ? 'Courses' : 'Learning Paths' }}</h3>
                            @forelse($products as $product)
                                @php
                                    $offer = ($kind === 'course' ? $courseOffers : $pathOffers)->get($product->id);
                                    $offerId = $kind.'-'.$product->id;
                                    $retryRow = $retryOffer && ($oldFields['kind'] ?? null) === $kind && (string) ($oldFields['target'] ?? '') === (string) $product->id;
                                @endphp
                                <details class="fs-commerce-offer" id="offer-{{ $offerId }}" @if($retryRow || session('saved_offer') === $offerId) open @endif>
                                    <summary class="fs-commerce-row">
                                        <span class="fs-commerce-row-copy">
                                            <strong>{{ $product->publishedVersion->title }}</strong>
                                            @if($offer)
                                                <small>{{ $offer->amount_minor === 0 ? 'Free' : CurrencyAmount::idr($offer->amount_minor) }} <span aria-hidden="true">·</span> {{ $offer->access_days ? $offer->access_days.' '.Str::plural('day', $offer->access_days) : 'Ongoing access' }}</small>
                                            @endif
                                        </span>
                                        <span @class(['fs-status', 'fs-status-published' => $offer?->is_published])>{{ $offer ? ($offer->is_published ? 'Published' : 'Draft') : 'No offer' }}</span>
                                        <i class="ph ph-caret-right fs-commerce-chevron" aria-hidden="true"></i>
                                    </summary>
                                    @include('commerce::backend.offer-editor')
                                </details>
                            @empty
                                <p class="fs-commerce-empty">{{ $kind === 'course' ? 'No published courses.' : 'No published learning paths.' }}</p>
                            @endforelse
                        </section>
                    @endforeach
                @endif
            </section>

            <section class="fs-panel fs-commerce-panel" id="plans" aria-labelledby="plans-title">
                <header class="fs-admin-panel-heading">
                    <h2 id="plans-title">Subscription Plans</h2>
                    @if($canEdit)
                        <a class="fs-button fs-button-outline" href="{{ route('backend.commerce.offers.index') }}#plan-editor"><i class="ph ph-plus" aria-hidden="true"></i> New plan</a>
                    @endif
                </header>
                @if($plans->isNotEmpty())
                    <ul class="fs-commerce-plans">
                        @foreach($plans as $plan)
                            <li>
                                <a class="fs-commerce-row" href="{{ route('backend.commerce.offers.index', ['plan' => $plan->slug]) }}#plan-editor" @if($plan->id === $editPlan?->id) aria-current="true" @endif>
                                    <span class="fs-commerce-row-copy">
                                        <strong>{{ $plan->name }}</strong>
                                        <small>
                                            {{ $plan->amount_minor === null ? 'Price not set' : CurrencyAmount::idr($plan->amount_minor) }}
                                            @if($plan->period_days)
                                                <span aria-hidden="true">·</span> {{ $plan->period_days }} {{ Str::plural('day', $plan->period_days) }}
                                            @endif
                                            <span aria-hidden="true">·</span> {{ $plan->courses->count() }} {{ Str::plural('course', $plan->courses->count()) }}
                                        </small>
                                    </span>
                                    <span @class(['fs-status', 'fs-status-published' => $plan->status === 'published'])>{{ Str::headline($plan->status) }}</span>
                                    <i class="ph ph-caret-right fs-commerce-chevron" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="fs-table-empty">No subscription plans yet.</p>
                @endif
                @if($canEdit)
                    @include('commerce::backend.plan-editor')
                @endif
            </section>
        </div>
    </section>
@endcomponent
