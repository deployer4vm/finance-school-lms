@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', 'Plans · Finance School')
    <section class="fs-page fs-section">
        <header class="fs-page-heading">
            <h1>Plans</h1>
            <p>Lihat pilihan akses belajar di Finance School.</p>
        </header>
        <div class="fs-course-grid">
            @forelse ($plans as $plan)
                <article class="fs-panel fs-path-card">
                    <h2>{{ $plan->name }}</h2>
                    @if ($plan->period_days)<p>Masa akses {{ $plan->period_days }} hari.</p>@endif
                    @if($plan->courses->isNotEmpty())
                        <ul class="space-y-1">
                            @foreach($plan->courses as $course)
                                <li><a class="fs-text-link" href="{{ route('academy.courses.show', $course->slug) }}">{{ $course->publishedVersion->title }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                    @if($paidCheckout && $plan->currency === 'IDR' && $plan->period_days > 0 && $plan->amount_minor > 0 && $plan->courses_count > 0 && $plan->courses->count() === $plan->courses_count)
                        @include('commerce::orders.action', ['priceMinor' => $plan->amount_minor, 'type' => 'subscription', 'slug' => $plan->slug])
                    @endif
                </article>
            @empty
                <div class="fs-empty"><h2>No plans yet</h2><p>Katalog dan materi Preview tetap bisa dijelajahi.</p><a class="fs-text-link" href="{{ route('academy.courses.index') }}">Explore Courses <i class="ph ph-arrow-right" aria-hidden="true"></i></a></div>
            @endforelse
        </div>
        <div class="fs-pagination">{{ $plans->links() }}</div>
    </section>
@endcomponent
