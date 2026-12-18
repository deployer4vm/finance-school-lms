<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class AcademyUserProvisioner
{
    /** @return array{email: string, name: string} */
    public function identity(string $email, string $name): array
    {
        $identity = Validator::make([
            'email' => Str::lower(trim($email)),
            'name' => trim($name),
        ], [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
        ])->validate();

        $this->ensureEmailAvailable($identity['email']);

        return $identity;
    }

    public function passwordHash(?string $password, ?string $confirmation): string
    {
        $credentials = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], [
            'password.*' => 'Gunakan password minimal 12 karakter dan masukkan konfirmasi yang sama.',
        ])->validate();

        return Hash::make($credentials['password']);
    }

    /** @param non-empty-list<array{email: string, name: string, role: string, password_hash: string}> $accounts */
    public function create(array $accounts, string $auditAction = 'academy.user.created'): void
    {
        try {
            DB::transaction(function () use ($accounts, $auditAction): void {
                (new AcademyRolesSeeder)->run();
                $roles = Role::whereIn('slug', array_column($accounts, 'role'))->get()->keyBy('slug');

                foreach ($accounts as $account) {
                    $this->ensureEmailAvailable($account['email']);
                    $role = $roles[$account['role']];
                    $user = User::create([
                        'email' => $account['email'],
                        'name' => $account['name'],
                        'password' => $account['password_hash'],
                        'status' => User::STATUS_ACTIVE,
                        'two_factor_enabled' => $role->slug === 'dev' || $role->canAccessBackend(),
                    ]);
                    $user->roles()->attach($role->id);
                    UserActivity::create([
                        'user_id' => $user->id,
                        'action' => $auditAction,
                        'module' => 'academy',
                        'feature' => 'provisioning',
                        'description' => 'Akun baru dibuat melalui console.',
                        'metadata' => ['source' => 'console', 'role' => $role->slug],
                    ]);
                }
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            foreach ($accounts as $account) {
                $this->ensureEmailAvailable($account['email']);
            }

            throw $exception;
        }
    }

    private function ensureEmailAvailable(string $email): void
    {
        if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => "Email {$email} sudah digunakan."]);
        }
    }
}
