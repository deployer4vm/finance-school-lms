<div class="home-landing fs-home">
    <section class="fs-hero" aria-labelledby="home-title">
        <div class="fs-hero-copy">
            <h1 id="home-title">Pahami uang. Kelola dengan lebih percaya diri.</h1>
            <p>Pelajari cara mengatur uang, membangun kebiasaan finansial, dan merencanakan masa depan dengan langkah yang bisa kamu praktikkan.</p>
            <div class="fs-actions">
                <a class="fs-button fs-button-light" href="{{ route('academy.courses.index') }}" wire:navigate>Explore Courses <span class="ph ph-arrow-right" aria-hidden="true"></span></a>
                <a class="fs-button fs-button-outline" href="{{ route('academy.paths.index') }}">Learning Paths</a>
            </div>
        </div>
        <div class="fs-hero-art" aria-hidden="true">
            <div class="fs-art-orbit"></div>
            <div class="fs-art-sheet">
                <div class="fs-art-icon"><span class="ph ph-chart-line-up"></span></div>
                <span class="fs-art-line"></span><span class="fs-art-line fs-art-line-short"></span>
                <div class="fs-art-bars"><i></i><i></i><i></i><i></i><i></i></div>
                <div class="fs-art-rule"></div>
            </div>
            <div class="fs-art-coin"><span class="ph ph-trend-up"></span></div>
            <div class="fs-art-note"><span class="ph ph-check-circle"></span><i></i><i></i></div>
        </div>
    </section>

    <section class="fs-section fs-home-courses" aria-labelledby="home-courses">
        <header class="fs-section-heading">
            <div><h2 id="home-courses">Mulai dari kelas pilihan</h2><p>Temukan materi yang bisa kamu pelajari sesuai ritmemu.</p></div>
            <a class="fs-text-link" href="{{ route('academy.courses.index') }}" wire:navigate>View all courses <span class="ph ph-arrow-up-right" aria-hidden="true"></span></a>
        </header>
        <div class="fs-course-grid">
            @forelse ($courses as $course)
                @include('academy::catalog.course-card', ['variant' => $loop->index % 3])
            @empty
                <div class="fs-empty"><h3>Kelas sedang disiapkan</h3><p>Kelas akan tampil di sini setelah dipublikasikan.</p></div>
            @endforelse
        </div>
    </section>

    @includeWhen(class_exists(\VmEngine\Cms\Support\CmsUrl::class), 'home::partials.cms-home')
</div>
