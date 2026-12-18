<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Database\Eloquent\Builder;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use VmEngine\SynAuth\Models\User;

class CourseAccess
{
    public function allows(User $user, Course $course): bool
    {
        return $user->isActive() && $this->activeGrants($user)->where('course_id', $course->id)->exists();
    }

    /** @param list<int> $courseIds
     * @return list<int>
     */
    public function accessibleCourseIds(User $user, array $courseIds): array
    {
        if (! $user->isActive() || $courseIds === []) {
            return [];
        }

        return $this->activeGrants($user)->whereIn('course_id', $courseIds)->distinct()->pluck('course_id')->all();
    }

    public function accessibleCourseQuery(User $user): Builder
    {
        return $this->activeGrants($user)->select('course_id');
    }

    private function activeGrants(User $user): Builder
    {
        $now = now();

        return CourseEntitlement::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')->where('starts_at', '<=', $now)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->where(function (Builder $query) use ($user, $now): void {
                $query->where(function (Builder $direct): void {
                    $direct->whereIn('source_kind', ['purchase', 'learning_path', 'free', 'manual'])
                        ->whereNull('subscription_id');
                })->orWhere(function (Builder $membership) use ($user, $now): void {
                    $membership->where('source_kind', 'subscription')
                        ->whereHas('subscription', function (Builder $subscription) use ($user, $now): void {
                            $subscription->where('user_id', $user->id)->where('status', 'active')
                                ->where('starts_at', '<=', $now)->where('period_end', '>', $now);
                        });
                });
            });
    }
}
