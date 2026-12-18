<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use VmEngine\SynAuth\Models\User;

class CourseEditorialAccess
{
    public static function isAdministrator(User $user): bool
    {
        return $user->isDev() || $user->hasAnyRole('super-admin|admin');
    }

    public function actor(Request $request, string $ability): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isActive() && $user->canAccessBackend() && $user->can($ability), 403);

        return $user;
    }

    public function scope(User $user, bool $includeReviews = false): Builder
    {
        return Course::query()->when(! self::isAdministrator($user), function (Builder $query) use ($user, $includeReviews): void {
            $query->where(function (Builder $scope) use ($user, $includeReviews): void {
                $scope->where('created_by', $user->id)->orWhereHas('instructors', fn (Builder $assigned) => $assigned->whereKey($user->id));
                if ($includeReviews && $user->can('academy.review.read')) {
                    $scope->orWhereHas('reviewers', fn (Builder $assigned) => $assigned->whereKey($user->id));
                }
            });
        });
    }

    public function reviewQueue(User $user): Builder
    {
        return $this->scope($user, true)
            ->where('status', '!=', 'archived')
            ->when(! self::isAdministrator($user), fn (Builder $query) => $query
                ->whereHas('reviewers', fn (Builder $assigned) => $assigned->whereKey($user->id)))
            ->whereHas('latestVersion', fn (Builder $query) => $query->where('workflow_status', 'in_review'));
    }

    public function canReview(User $user, Course $course, CourseVersion $version): bool
    {
        return $user->can('academy.review.update')
            && $course->reviewers->contains('id', $user->id)
            && $user->id !== $course->created_by
            && $user->id !== $version->submitted_by
            && ! $course->instructors->contains('id', $user->id);
    }

    public function canEdit(User $user, Course $course): bool
    {
        return $user->isActive() && $user->can('academy.courses.update') && $this->scope($user)->whereKey($course->id)->exists();
    }
}
