<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathEnrollment;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class LearningPathAccess
{
    public function __construct(private CourseAccess $courses) {}

    public function canEnroll(User $user, LearningPathVersion $version): bool
    {
        return $user->canAccessFrontend()
            && $this->courses->accessibleCourseIds($user, $version->publicCourses()->pluck('academy_course_versions.course_id')->unique()->values()->all()) !== [];
    }

    public function enroll(User $user, LearningPath $path): LearningPathEnrollment
    {
        return DB::transaction(function () use ($user, $path): LearningPathEnrollment {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $path = LearningPath::query()->inCatalog()->whereKey($path->id)->lockForUpdate()->firstOrFail();

            if ($enrollment = $path->enrollments()->where('user_id', $user->id)->first()) {
                return $enrollment;
            }

            $version = $path->publishedVersion()->firstOrFail();
            abort_unless($this->canEnroll($user, $version), 403, 'Akunmu memerlukan akses aktif ke salah satu kelas di jalur ini.');

            return $path->enrollments()->create(['user_id' => $user->id, 'learning_path_version_id' => $version->id]);
        }, 3);
    }

    public function grant(User $operator, User $learner, LearningPath $path, ?DateTimeInterface $expiresAt): void
    {
        DB::transaction(function () use ($operator, $learner, $path, $expiresAt): void {
            $learner = User::whereKey($learner->id)->lockForUpdate()->firstOrFail();
            $path = LearningPath::whereKey($path->id)->lockForUpdate()->firstOrFail();
            if (! $learner->isActive() || ! $learner->canAccessFrontend()) {
                throw ValidationException::withMessages(['email' => 'Pilih akun peserta yang aktif dan memiliki akses ke halaman belajar.']);
            }
            if ($path->status !== 'published' || ! $path->publishedVersion()->exists()) {
                throw ValidationException::withMessages(['email' => 'Publish jalur ini sebelum memberikan akses.']);
            }

            $enrollment = $path->enrollments()->where('user_id', $learner->id)->with('version')->first();
            $version = $enrollment?->version ?? $path->publishedVersion()->firstOrFail();
            $courseIds = $version->publicCourses()->pluck('academy_course_versions.course_id')->unique();
            if ($courseIds->isEmpty() || $courseIds->count() !== $version->courses()->distinct()->count('academy_course_versions.course_id')) {
                throw ValidationException::withMessages(['email' => 'Periksa kurikulum versi ini. Semua kelas harus tersedia sebelum akses jalur dapat diberikan.']);
            }

            $enrollment ??= $path->enrollments()->create(['user_id' => $learner->id, 'learning_path_version_id' => $version->id]);
            $now = now();
            $changed = false;
            foreach ($courseIds as $courseId) {
                $grant = CourseEntitlement::firstOrNew([
                    'user_id' => $learner->id, 'course_id' => $courseId,
                    'source_kind' => 'learning_path', 'source_key' => $this->sourceKey($path),
                ]);
                if ($grant->exists && $grant->revoked_at === null && $grant->starts_at->lte($now)
                    && $grant->expires_at?->getTimestamp() === $expiresAt?->getTimestamp()) {
                    continue;
                }

                $grant->fill(['starts_at' => $now, 'expires_at' => $expiresAt, 'revoked_at' => null])->save();
                $changed = true;
            }

            if ($changed) {
                $this->record($operator, $learner, $path, 'granted', $enrollment->id, $expiresAt);
            }
        }, 3);
    }

    public function revoke(User $operator, User $learner, LearningPath $path): void
    {
        DB::transaction(function () use ($operator, $learner, $path): void {
            User::whereKey($learner->id)->lockForUpdate()->firstOrFail();
            $path = LearningPath::whereKey($path->id)->lockForUpdate()->firstOrFail();
            $changed = CourseEntitlement::query()
                ->where('user_id', $learner->id)->where('source_kind', 'learning_path')->where('source_key', $this->sourceKey($path))
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);

            if ($changed) {
                $enrollmentId = $path->enrollments()->where('user_id', $learner->id)->value('id');
                $this->record($operator, $learner, $path, 'revoked', $enrollmentId);
            }
        }, 3);
    }

    private function sourceKey(LearningPath $path): string
    {
        return 'academy-path:'.$path->public_id;
    }

    private function record(User $operator, User $learner, LearningPath $path, string $action, ?int $enrollmentId, ?DateTimeInterface $expiresAt = null): void
    {
        UserActivity::create([
            'user_id' => $learner->id,
            'action' => 'academy.path_access.'.$action,
            'module' => 'academy',
            'feature' => 'learning_paths',
            'description' => 'Learning path access updated in Admin.',
            'metadata' => [
                'actor_id' => $operator->id,
                'path_id' => $path->id,
                'enrollment_id' => $enrollmentId,
                'expires_at' => $expiresAt?->format(DATE_ATOM),
            ],
        ]);
    }
}
