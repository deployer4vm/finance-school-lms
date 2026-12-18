<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

#[Signature('academy:access {email} {course : Slug kelas} {--until= : ISO 8601 dengan offset, contoh 2027-01-01T23:59:59+07:00} {--no-expiry : Akses tanpa tanggal akhir} {--revoke : Cabut hanya grant pilot console}')]
#[Description('Mengelola akses manual peserta melalui console operator, tanpa mengubah pembelian/subscription')]
class ManageAcademyAccess extends Command
{
    public function handle(): int
    {
        $revoke = (bool) $this->option('revoke');
        $until = $this->option('until');
        $noExpiry = (bool) $this->option('no-expiry');
        if (($revoke && ($until || $noExpiry)) || (! $revoke && (($until !== null) === $noExpiry))) {
            $this->error('Pilih tepat satu: --until, --no-expiry, atau --revoke.');

            return self::FAILURE;
        }
        $expires = null;
        if ($until !== null) {
            $validator = Validator::make(['until' => $until], ['until' => ['required', 'date_format:Y-m-d\\TH:i:sP', 'after:now']]);
            if ($validator->fails()) {
                $this->error('Tanggal akhir harus di masa depan dengan format ISO 8601 dan offset zona waktu.');

                return self::FAILURE;
            }
            $expires = CarbonImmutable::parse($until)->utc();
        }
        $user = User::whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $this->argument('email')))])->first();
        $course = Course::where('slug', (string) $this->argument('course'))->first();
        if (! $user || ! $course || (! $revoke && (! $user->isActive() || ! $user->canAccessFrontend() || $course->status !== 'published' || ! $course->publishedVersion()->exists()))) {
            $this->error('Peserta/kelas tidak ditemukan atau belum siap menerima akses.');

            return self::FAILURE;
        }
        $result = DB::transaction(function () use ($user, $course, $expires, $revoke): string {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $key = ['user_id' => $user->id, 'course_id' => $course->id, 'source_kind' => 'manual', 'source_key' => 'console-pilot'];
            $grant = CourseEntitlement::where($key)->first();
            if ($revoke) {
                if (! $grant || $grant->revoked_at !== null) {
                    return 'Grant pilot sudah tidak aktif atau belum pernah dibuat.';
                }
                $grant->update(['revoked_at' => now()]);
            } else {
                if ($grant && $grant->revoked_at === null) {
                    return 'Grant pilot sudah ada. Tidak ada masa akses atau data yang diubah; cabut dahulu jika perlu menggantinya.';
                }
                if ($grant) {
                    $grant->update(['starts_at' => now(), 'expires_at' => $expires, 'revoked_at' => null]);
                } else {
                    $grant = CourseEntitlement::create([...$key, 'starts_at' => now(), 'expires_at' => $expires]);
                }
            }
            UserActivity::create([
                'user_id' => $user->id, 'action' => $revoke ? 'academy.access.revoked' : 'academy.access.granted',
                'module' => 'academy', 'feature' => 'access', 'description' => 'Akses pilot dikelola melalui console operator.',
                'metadata' => ['source' => 'console', 'course_id' => $course->id, 'grant_id' => $grant->id, 'expires_at' => $expires?->toIso8601String()],
            ]);

            return $revoke ? 'Grant pilot dicabut. Grant lain dan progress tidak diubah.' : 'Grant pilot dibuat. Peserta dapat mulai melalui katalog kelas.';
        });
        $this->info($result);

        return self::SUCCESS;
    }
}
