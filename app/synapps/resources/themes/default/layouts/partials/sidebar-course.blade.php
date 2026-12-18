@php
    $courseId = request()->routeIs('backend.academy.courses.*', 'backend.academy.practical.*')
        ? request()->route('publicId')
        : $courseFromInbox;
    $contextCourse = null;
    if ($canReadCourses && is_string($courseId) && Str::isUuid($courseId)) {
        $editorialAccess = app(\SynApps\Modules\Academy\Services\CourseEditorialAccess::class);
        $contextCourse = $editorialAccess->scope($actor, true)->where('public_id', $courseId)->first();
    }
@endphp

@if ($contextCourse)
    @php
        $courseRoutes = [
            'courses.curriculum' => ['Curriculum', 'ph-list-bullets'],
            'courses.pretest' => ['Pretest', 'ph-clipboard-text'],
            'courses.assessment' => ['Final Assessment', 'ph-exam'],
            'practical.show' => ['Practical Assignment', 'ph-pencil-line'],
        ];
        if (\SynApps\Modules\Academy\Services\CourseEditorialAccess::isAdministrator($actor) && $actor->can('academy.assignments.update')) {
            $courseRoutes['courses.access-codes.index'] = ['Access Codes', 'ph-key'];
        }
        if ($actor->can('academy.certificates.read')) {
            $courseRoutes['courses.graduates'] = ['Certificates', 'ph-certificate'];
        }
        $canEditCourse = $editorialAccess->canEdit($actor, $contextCourse);
        if ($canEditCourse) {
            $courseRoutes += [
                'courses.edit' => ['Course Details', 'ph-note-pencil'],
                'courses.participants.index' => ['Participants', 'ph-users'],
                'courses.feedback' => ['Student Feedback', 'ph-star'],
            ];
        }
        $courseLinks = [];
        foreach ($courseRoutes as $page => [$label, $icon]) {
            $routeName = "backend.academy.$page";
            $courseLinks[] = [$label, $icon, $routeName, [$routeName], 'params' => $courseId];
        }
        if ($canEditCourse) {
            $courseLinks[] = ['Course Q&A', 'ph-chats', 'backend.academy.course-qa.index', ['backend.academy.course-qa.index'], 'params' => ['course' => $courseId]];
        }
    @endphp
    @include('theme::partials.sidebar-group', ['title' => 'Course Editor', 'icon' => 'ph-note-pencil', 'links' => $courseLinks, 'open' => true])
@endif