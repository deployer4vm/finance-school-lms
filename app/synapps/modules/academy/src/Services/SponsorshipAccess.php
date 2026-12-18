<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\SponsorshipAward;
use SynApps\Modules\Academy\Models\SponsorshipProgram;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class SponsorshipAccess
{
    public function award(SponsorshipProgram $program, User $learner, User $operator): void
    {
        DB::transaction(function () use ($program, $learner, $operator): void {
            $learner = User::whereKey($learner->id)->lockForUpdate()->firstOrFail();
            abort_unless($learner->isActive() && $learner->hasVerifiedEmail() && $learner->canAccessFrontend(), 409, 'Select an active learner with a verified email.');
            $program = SponsorshipProgram::whereKey($program->id)->lockForUpdate()->firstOrFail();
            $existing = $program->awards()->where('user_id', $learner->id)->first();
            if ($existing && $existing->revoked_at === null) {
                return;
            }

            abort_unless($program->status === 'active' && $program->course()->inCatalog()->exists(), 409, 'Activate the program and publish its course before awarding access.');
            abort_if($program->awards()->whereNull('revoked_at')->count() >= $program->capacity, 409, 'All program slots have been allocated.');

            $starts = now();
            $ends = $program->access_days === null ? null : $starts->copy()->addDays($program->access_days);
            $award = $program->awards()->updateOrCreate(['user_id' => $learner->id], [
                'awarded_at' => $starts, 'ends_at' => $ends, 'revoked_at' => null,
            ]);
            CourseEntitlement::updateOrCreate([
                'user_id' => $learner->id, 'course_id' => $program->course_id,
                'source_kind' => 'manual', 'source_key' => $award->sourceKey(),
            ], ['starts_at' => $starts, 'expires_at' => $ends, 'revoked_at' => null]);
            $this->record($award, $operator, 'awarded');
        }, 3);
    }

    public function revoke(SponsorshipProgram $program, int $awardId, User $operator): void
    {
        DB::transaction(function () use ($program, $awardId, $operator): void {
            $program = SponsorshipProgram::whereKey($program->id)->lockForUpdate()->firstOrFail();
            $award = $program->awards()->findOrFail($awardId);
            if ($award->revoked_at !== null) {
                return;
            }

            $stamp = now();
            $award->update(['revoked_at' => $stamp]);
            CourseEntitlement::where('user_id', $award->user_id)->where('course_id', $program->course_id)
                ->where('source_kind', 'manual')->where('source_key', $award->sourceKey())
                ->whereNull('revoked_at')->update(['revoked_at' => $stamp]);
            $this->record($award, $operator, 'revoked');
        }, 3);
    }

    private function record(SponsorshipAward $award, User $operator, string $state): void
    {
        UserActivity::create([
            'user_id' => $award->user_id, 'action' => 'academy.sponsorship.'.$state,
            'module' => 'academy', 'feature' => 'sponsorship', 'description' => 'Sponsored course access updated.',
            'metadata' => ['award_id' => $award->id, 'program_id' => $award->sponsorship_program_id, 'actor_id' => $operator->id],
        ]);
    }
}
