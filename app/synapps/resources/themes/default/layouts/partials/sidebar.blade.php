<aside class="sidebar open" id="workspace-sidebar" :class="{ 'open': !sidebarToggle }">
    <div class="sidebar-header">
        <a class="fs-sidebar-brand" href="{{ backend_route('home.dashboard') }}">
            @include('theme::partials.finance-brand', ['collapsible' => true])
        </a>
    </div>
    <div class="menu-container">
        <nav x-data="{ selected: '{{ synav()->getActiveMenu() }}' }" aria-label="Workspace navigation">
            @php
                $workspaceNavigation = synav()->backend();
                array_walk_recursive($workspaceNavigation, static function (&$value, $key): void {
                    if ($key === 'name' && is_string($value) && Str::startsWith($value, '__')) {
                        $value = __(substr($value, 2), [], 'en');
                    }
                });
                $actor = auth()->user();
                $canReadCourses = $actor->can('academy.courses.read');
                $canManageCourses = $canReadCourses && $actor->can('academy.courses.update');
                $courseFromInbox = request()->routeIs('backend.academy.course-qa.index') ? request()->query('course') : null;
                $academyLinks = array_filter([
                    ['Courses', 'ph-book-open', 'backend.academy.courses.index', ['backend.academy.courses.index', 'backend.academy.courses.create'], $canReadCourses],
                    ['Learning Paths', 'ph-path', 'backend.academy.paths.index', ['backend.academy.paths.*'], $canManageCourses],
                    ['Question Bank', 'ph-exam', 'backend.academy.question-bank.index', ['backend.academy.question-bank.*'], $canManageCourses],
                    ['Course Q&A', 'ph-chats', 'backend.academy.course-qa.index', $courseFromInbox ? [] : ['backend.academy.course-qa.*'], $canManageCourses],
                    ['Review Queue', 'ph-clipboard-text', 'backend.academy.review.index', ['backend.academy.review.index'], $canReadCourses && $actor->can('academy.review.read')],
                ], static fn (array $link): bool => $link[4]);
                $operationsLinks = [];
                if ($actor->can('academy.operations.read')) {
                    foreach ([
                        'delivery' => ['Delivery Setup', 'ph-list-checks'],
                        'resources' => ['Resources', 'ph-books'],
                        'institutions' => ['Institutions', 'ph-buildings'],
                        'quizzes' => ['Daily Quizzes', 'ph-calendar-check'],
                        'sponsorship' => ['Sponsorship', 'ph-hand-heart'],
                        'support' => ['Support Inbox', 'ph-chat-circle-dots'],
                        'report' => ['Reports', 'ph-chart-bar'],
                    ] as $page => [$label, $icon]) {
                        $operationsLinks[] = [$label, $icon, "backend.academy.$page.index", ["backend.academy.$page.*"]];
                    }
                }
                $commerceLinks = array_filter([
                    ['Orders', 'ph-receipt', 'backend.commerce.orders.index', ['backend.commerce.orders.*'], $actor->can('commerce.orders.read')],
                    ['Offers and Plans', 'ph-tag', 'backend.commerce.offers.index', ['backend.commerce.offers.*'], $actor->can('commerce.catalog.read')],
                    ['Vouchers', 'ph-ticket', 'backend.commerce.vouchers.index', ['backend.commerce.vouchers.*'], $actor->can('commerce.catalog.read')],
                ], static fn (array $link): bool => $link[4]);
            @endphp
            <ul class="menu">
                @foreach ($workspaceNavigation as $key => $menu)
                    @switch($key)
                        @case('academy')
                            @include('theme::partials.sidebar-group', ['title' => 'Academy', 'icon' => 'ph-book-open', 'links' => $academyLinks])
                            @include('theme::partials.sidebar-course')
                            @include('theme::partials.sidebar-group', ['title' => 'Academy Operations', 'icon' => 'ph-list-checks', 'links' => $operationsLinks])
                            @break
                        @case('commerce')
                            @include('theme::partials.sidebar-group', ['title' => 'Commerce', 'icon' => 'ph-storefront', 'links' => $commerceLinks])
                            @break
                        @default
                            <x-synapse::nav.menu-item :item="$menu" :itemKey="$key" />
                    @endswitch
                @endforeach
            </ul>
        </nav>
    </div>
</aside>