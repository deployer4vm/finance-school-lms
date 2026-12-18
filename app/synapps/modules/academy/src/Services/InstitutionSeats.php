<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\Institution;
use SynApps\Modules\Academy\Models\InstitutionSeat;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class InstitutionSeats
{
    public function change(Institution $institution, int $packageId, int $userId, User $operator, bool $allocate): void
    {
        DB::transaction(function () use ($institution, $packageId, $userId, $operator, $allocate): void {
            $institution = Institution::whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $package = $institution->packages()->whereKey($packageId)->lockForUpdate()->firstOrFail();
            $learner = $institution->members()->whereKey($userId)->firstOrFail();
            $seat = $package->seats()->where('user_id', $userId)->first();

            if ($allocate) {
                abort_unless($learner->isActive() && $learner->canAccessFrontend() && $learner->hasVerifiedEmail(), 409, 'Select an active learner with a verified email.');
                abort_unless($package->course()->inCatalog()->exists(), 409, 'Publish the course before allocating seats.');
                if ($seat && $seat->revoked_at === null) {
                    return;
                }
                abort_if($package->seats()->whereNull('revoked_at')->count() >= $package->capacity, 409, 'This package has no available seats.');
                $seat ??= $package->seats()->create(['institution_id' => $institution->id, 'user_id' => $learner->id]);
                $seat->update(['revoked_at' => null]);
                CourseEntitlement::updateOrCreate(
                    ['user_id' => $userId, 'course_id' => $package->course_id, 'source_kind' => 'manual', 'source_key' => $seat->sourceKey()],
                    ['starts_at' => now(), 'expires_at' => null, 'revoked_at' => null],
                );
            } else {
                if (! $seat || $seat->revoked_at !== null) {
                    return;
                }
                $seat->update(['revoked_at' => now()]);
                CourseEntitlement::where('user_id', $userId)->where('course_id', $package->course_id)
                    ->where('source_kind', 'manual')->where('source_key', $seat->sourceKey())
                    ->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }

            $this->record($learner, $operator, $seat, $allocate);
        }, 3);
    }

    private function record(User $learner, User $operator, InstitutionSeat $seat, bool $allocated): void
    {
        UserActivity::create([
            'user_id' => $learner->id,
            'action' => $allocated ? 'academy.institution_seat.allocated' : 'academy.institution_seat.revoked',
            'module' => 'academy', 'feature' => 'institutions', 'description' => 'Institution seat updated.',
            'metadata' => ['seat_id' => $seat->id, 'institution_id' => $seat->institution_id, 'actor_id' => $operator->id],
        ]);
    }
}
