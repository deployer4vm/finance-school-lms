@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', $resource->title.' · Finance School')
    <article class="fs-page fs-section space-y-5">
        <a class="fs-text-link" href="{{ route('academy.resources.index') }}">Back to resources</a>
        <header class="fs-page-heading">
            <p class="fs-kicker">{{ \SynApps\Modules\Academy\Models\AcademyResource::KINDS[$resource->kind] }}</p>
            <h1>{{ $resource->title }}</h1>
            @if($resource->summary)<p>{{ $resource->summary }}</p>@endif
        </header>
        @include('theme::partials.form-feedback')
        <div class="fs-panel space-y-4 p-4 sm:p-5">
            @if($canAccess)
                @if ($resource->content)
                    @include('academy::formatted-content', ['text' => $resource->content, 'html' => $resource->content_html])
                @endif
                @if($resource->attachment_path)
                    <div class="flex flex-wrap items-center gap-3">
                        @if($resource->kind === 'ebook')
                            <a class="fs-button fs-button-primary" href="{{ route('academy.resources.read', $resource->slug) }}">
                                {{ $savedPage === null ? 'Read e-book' : 'Resume reading · Page '.$savedPage }}
                            </a>
                        @endif
                        @if($resource->allowsDownload())
                            <a class="fs-button fs-button-outline" href="{{ route('academy.resources.download', $resource->slug) }}">Download PDF</a>
                        @endif
                    </div>
                @endif
                @if($resource->kind === 'live' && $resource->starts_at && $resource->ends_at)
                    <div class="flex flex-wrap gap-x-2 gap-y-1" aria-label="Live session schedule">
                        <time class="whitespace-nowrap" datetime="{{ $resource->starts_at->toIso8601String() }}">{{ $resource->starts_at->format('d M Y H:i T') }}</time>
                        <span>to</span>
                        <time class="whitespace-nowrap" datetime="{{ $resource->ends_at->toIso8601String() }}">{{ $resource->ends_at->format('d M Y H:i T') }}</time>
                    </div>
                    <p>{{ $resource->liveRoomState() }}</p>
                    @if ($registration)
                        <p>Registered</p>
                        @if ($registration->attendance_status !== null || $resource->ends_at->lte(now()))
                            <p>Attendance · {{ $registration->attendanceLabel() }}</p>
                        @endif
                        @if ($resource->liveRoomOpen())
                            <form method="POST" action="{{ route('academy.resources.join', $resource->slug) }}">
                                @csrf
                                <button class="fs-button fs-button-primary" type="submit">Join live session</button>
                            </form>
                        @endif
                    @elseif ($resource->ends_at->isFuture())
                        @auth
                            <form method="POST" action="{{ route('academy.resources.register', $resource->slug) }}">
                                @csrf
                                <button class="fs-button fs-button-primary" type="submit">Register for session</button>
                            </form>
                        @else
                            <a class="fs-button fs-button-primary" href="{{ route('auth.login') }}">Sign in to register</a>
                        @endauth
                    @endif
                @endif
            @else
                @if ($resource->ebook_price_minor !== null)
                    <p><strong>{{ \SynApps\Modules\Commerce\Services\CurrencyAmount::idr($resource->ebook_price_minor) }}</strong></p>
                    @unless ($canPurchase)<p>New purchases are currently unavailable.</p>@endunless
                @elseif ($resource->accessCourse)
                    <p>Resource ini tersedia untuk peserta yang memiliki akses aktif ke kelas terkait.</p>
                @endif
                <div class="flex flex-wrap items-center gap-3">
                    @if ($canPurchase)
                        <a class="fs-button fs-button-primary" href="{{ route('commerce.checkout.preview', ['ebook', $resource->slug]) }}">
                            {{ auth()->check() ? 'Buy e-book' : 'Sign in to purchase' }}
                        </a>
                    @elseif ($resource->accessCourse)
                        <a class="fs-button fs-button-outline" href="{{ route('academy.courses.show', $resource->accessCourse->slug) }}">View course</a>
                        @guest<a class="fs-text-link" href="{{ route('auth.login') }}">Sign in</a>@endguest
                    @endif
                    @if ($hasPreview)
                        <a class="fs-button fs-button-outline" href="{{ route('academy.resources.preview', $resource->slug) }}">Read preview</a>
                    @endif
                </div>
            @endif
        </div>
    </article>
@endcomponent
