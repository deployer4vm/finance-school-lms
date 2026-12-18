<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseAccessCode;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class CourseAccessCodes
{
    /** @return array{CourseAccessCode, string} */
    public function issue(Course $course, User $actor, string $label, int $redeemDays, int $accessDays): array
    {
        $secret = bin2hex(random_bytes(16));
        $code = DB::transaction(function () use ($course, $actor, $label, $redeemDays, $accessDays, $secret): CourseAccessCode {
            $course = Course::query()->inCatalog()->lockForUpdate()->findOrFail($course->id);
            $code = $course->accessCodes()->create([
                'issued_by' => $actor->id,
                'label' => $label,
                'code_hash' => hash('sha256', $secret),
                'access_days' => $accessDays,
                'expires_at' => now()->addDays($redeemDays),
            ]);
            $this->record($actor, $code, 'issued');

            return $code;
        }, 3);

        return [$code, strtoupper(implode('-', str_split($secret, 8)))];
    }

    public function redeem(Course $course, User $learner, string $secret): bool
    {
        return DB::transaction(function () use ($course, $learner, $secret): bool {
            $learner = User::whereKey($learner->id)->lockForUpdate()->firstOrFail();
            abort_unless($learner->isActive() && $learner->canAccessFrontend(), 403);
            $course = Course::query()->inCatalog()->lockForUpdate()->findOrFail($course->id);
            $code = $course->accessCodes()->where('code_hash', hash('sha256', $secret))->lockForUpdate()->first();

            if (! $code || $code->revoked_at !== null) {
                return false;
            }
            $now = now();
            if ($code->entitlement_id !== null) {
                $grant = $code->entitlement;

                return $grant->user_id === $learner->id && $grant->revoked_at === null && $grant->expires_at->gt($now);
            }
            if ($code->expires_at->lte($now)) {
                return false;
            }

            $entitlement = CourseEntitlement::create([
                'user_id' => $learner->id,
                'course_id' => $course->id,
                'source_kind' => 'manual',
                'source_key' => 'course-code:'.$code->id,
                'starts_at' => $now,
                'expires_at' => $now->copy()->addDays($code->access_days),
            ]);
            $code->update(['entitlement_id' => $entitlement->id]);
            $this->record($learner, $code, 'redeemed');

            return true;
        }, 3);
    }

    public function revoke(Course $course, User $actor, int $codeId): void
    {
        DB::transaction(function () use ($course, $actor, $codeId): void {
            $course = Course::whereKey($course->id)->lockForUpdate()->firstOrFail();
            $code = $course->accessCodes()->lockForUpdate()->findOrFail($codeId);
            if ($code->revoked_at !== null) {
                return;
            }

            $now = now();
            $code->update(['revoked_at' => $now, 'revoked_by' => $actor->id]);
            if ($code->entitlement_id !== null) {
                $code->entitlement()->where('course_id', $course->id)->where('source_kind', 'manual')
                    ->where('source_key', 'course-code:'.$code->id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            }

            $this->record($actor, $code, 'revoked');
        }, 3);
    }

    private function record(User $actor, CourseAccessCode $code, string $action): void
    {
        UserActivity::create([
            'user_id' => $actor->id,
            'action' => 'academy.course_access_code.'.$action,
            'module' => 'academy',
            'feature' => 'access',
            'description' => 'Course access code updated.',
            'metadata' => ['actor_id' => $actor->id, 'course_id' => $code->course_id, 'code_id' => $code->id, 'entitlement_id' => $code->entitlement_id],
        ]);
    }
}
