<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Database\Eloquent\Collection;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\LearningPathEnrollment;
use VmEngine\SynAuth\Models\User;

class LearningPathProgress
{
    public function __construct(private CourseAccess $access) {}

    /**
     * @param  Collection<int, LearningPathEnrollment>  $paths
     * @return array<int, array{courses: array, completed: int, total: int, percent: int, next: ?CourseVersion}>
     */
    public function forEnrollments(User $user, Collection $paths): array
    {
        $paths->loadMissing('version.courses.course');
        $courseIds = $paths->flatMap(fn (LearningPathEnrollment $path) => $path->version->courses->pluck('course_id'))
            ->unique()->values()->all();
        $access = array_fill_keys($this->access->accessibleCourseIds($user, $courseIds), true);
        $courses = Enrollment::query()->where('user_id', $user->id)->where('active_slot', 1)
            ->whereIn('course_id', $courseIds)->get(['course_id', 'status'])->keyBy('course_id');

        return $paths->mapWithKeys(function (LearningPathEnrollment $path) use ($access, $courses): array {
            $required = [];
            $states = [];
            $next = null;
            $sequenceOpen = true;

            foreach ($path->version->courses as $version) {
                $status = $courses->get($version->course_id)?->status;
                $complete = $status === 'completed';
                $available = isset($access[$version->course_id]) && $version->course->status === 'published'
                    && $version->published_at?->lte(now()) && $status !== 'suspended'
                    && (! $path->version->ordered_progress || $sequenceOpen || $complete);
                $states[$version->id] = [
                    'available' => $available,
                    'status' => $complete ? 'Completed' : match (true) {
                        ! $available => 'Locked',
                        $status === 'in_progress' => 'In progress',
                        default => 'Not started',
                    },
                ];

                if ($version->pivot->mandatory) {
                    $required[$version->course_id] = $complete;
                    $sequenceOpen = $sequenceOpen && $complete;
                    if ($available && ! $complete && $next === null) {
                        $next = $version;
                    }
                }
            }

            $total = count($required);
            $completed = count(array_filter($required));

            return [$path->id => [
                'courses' => $states,
                'completed' => $completed,
                'total' => $total,
                'percent' => $total === 0 ? 0 : (int) floor($completed * 100 / $total),
                'next' => $next,
            ]];
        })->all();
    }
}
