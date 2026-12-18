@component(theme_service()->resolveThemeLayout('frontend'))
    @slot('title', $version->title.' · Finance School')
    @php
        $lessons = $version->modules->flatMap(fn ($module) => $module->lessons);
        $firstPreview = $lessons->first(fn ($lesson) => $previewBodies->has($lesson->id));
    @endphp
    <article class="fs-page fs-course-detail">
        <a class="fs-text-link" href="{{ route('academy.courses.index') }}"><span class="ph ph-arrow-left" aria-hidden="true"></span> Back to courses</a>
        <header class="fs-detail-heading">
            <h1>{{ $version->title }}</h1>
            @if (filled($version->overview))
                @include('academy::formatted-content', ['text' => $version->overview, 'html' => $version->overview_html])
            @endif
            <div class="fs-course-meta">
                @include('academy::catalog.catalog-meta', ['version' => $version])
                <span><i class="ph ph-stack" aria-hidden="true"></i> {{ $version->modules->count() }} {{ Str::plural('module', $version->modules->count()) }}</span>
                <span><i class="ph ph-book-open" aria-hidden="true"></i> {{ $lessons->count() }} {{ Str::plural('lesson', $lessons->count()) }}</span>
            </div>
        </header>
        @include('theme::partials.form-feedback')
        <div class="fs-detail-grid">
            <aside class="fs-panel fs-access" aria-labelledby="course-access-title">
                <div class="fs-access-copy">
                    <h2 id="course-access-title">Course Access</h2>
                    @auth
                        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
                        @if ($canLearn)
                            <form method="POST" action="{{ route('academy.learning.start', $course->slug) }}">
                                @csrf
                                <button class="fs-button fs-button-primary" type="submit">Start or resume learning</button>
                            </form>
                        @else
                            @if($priceMinor === null)<p>Akunmu memerlukan akses aktif untuk mulai belajar di kelas ini.</p>@endif
                            @include('commerce::orders.action', ['type' => 'course', 'slug' => $course->slug])
                        @endif
                        <form method="POST" action="{{ route($bookmarked ? 'academy.bookmarks.destroy' : 'academy.bookmarks.store', $course->slug) }}">
                            @csrf
                            @if($bookmarked) @method('DELETE') @endif
                            <button class="fs-button fs-button-outline" type="submit">{{ $bookmarked ? 'Remove saved course' : 'Save course' }}</button>
                        </form>
                        <details @if ($errors->accessCode->any()) open @endif>
                            <summary class="fs-text-link cursor-pointer">Redeem access code</summary>
                            <form method="POST" action="{{ route('academy.courses.access-codes.redeem', $course->slug) }}" class="mt-3 space-y-2">
                                @csrf
                                <label for="course-access-code">Course access code</label>
                                <input id="course-access-code" class="form-input" name="access_code" maxlength="48" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
                                @error('access_code', 'accessCode')<p role="alert">{{ $message }}</p>@enderror
                                <button type="submit" class="fs-button fs-button-outline">Redeem code</button>
                            </form>
                        </details>
                        <a class="fs-text-link" href="{{ route('academy.learning.index') }}">My Learning</a>
                    @else
                        @include('commerce::orders.action', ['type' => 'course', 'slug' => $course->slug])
                        <p>Masuk untuk membuka kelas yang tersedia di akunmu.</p>
                        <a class="fs-button fs-button-primary" href="{{ route('auth.login') }}">Sign in</a>
                    @endauth
                    @if ($firstPreview)
                        <a class="fs-button fs-button-outline" href="{{ route('academy.courses.preview', [$course->slug, $firstPreview->id]) }}">Read preview <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
                    @endif
                </div>
            </aside>
            <section class="fs-syllabus" aria-labelledby="syllabus-title">
                <h2 id="syllabus-title">Syllabus</h2>
                @forelse ($version->modules as $module)
                    <section class="fs-module">
                        <h3><span class="fs-module-index">{{ $loop->iteration }}</span> {{ $module->title }}</h3>
                        <ul>
                            @foreach ($module->lessons as $lesson)
                                <li>
                                    <div class="fs-lesson-row">
                                        <i class="ph {{ ['reading' => 'ph-article', 'video' => 'ph-play-circle', 'audio' => 'ph-headphones', 'document' => 'ph-file-pdf'][$lesson->type] ?? 'ph-file' }}" aria-hidden="true"></i>
                                        <span>{{ $lesson->title }}</span>
                                        @if ($previewBodies->has($lesson->id))
                                            <details class="fs-inline-preview">
                                                <summary><i class="ph ph-caret-right" aria-hidden="true"></i> Read preview</summary>
                                                <div class="fs-preview-excerpt">
                                                    <div class="fs-reading">{{ $previewBodies->get($lesson->id) }}</div>
                                                    <a class="fs-text-link" href="{{ route('academy.courses.preview', [$course->slug, $lesson->id]) }}">Open preview <i class="ph ph-arrow-up-right" aria-hidden="true"></i></a>
                                                </div>
                                            </details>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @empty
                    <div class="fs-empty"><p>Silabus sedang disiapkan.</p></div>
                @endforelse
                @include('academy::catalog.catalog-sections', ['version' => $version])
                <section class="fs-course-reviews" aria-labelledby="course-reviews-title">
                    <h2 id="course-reviews-title">Course Reviews</h2>
                    @if ($ratings->total)
                        <p class="mt-2"><i class="ph ph-star" aria-hidden="true"></i> {{ number_format((float) $ratings->average, 1) }} out of 5 · {{ $ratings->total }} {{ Str::plural('rating', $ratings->total) }}</p>
                        @if ($publicReviews->isNotEmpty())
                            <ul class="mt-4 space-y-4">
                                @foreach ($publicReviews as $review)
                                    <li class="fs-panel px-4 py-3">
                                        <p class="font-semibold">{{ $review->rating }} out of 5</p>
                                        <p class="mt-1 break-words whitespace-pre-line">{{ $review->comment }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @else
                        <p class="mt-2">No reviews yet.</p>
                    @endif
                </section>
            </section>
        </div>
    </article>
@endcomponent
