<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

class PilotAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $root = base_path('storage/pilot-runtime');
        $database = config('database.connections.sqlite.database');
        if (! app()->environment('pilot') || config('database.default') !== 'sqlite'
            || realpath(storage_path()) !== realpath($root)
            || realpath((string) $database) !== realpath($root.'/pilot.sqlite')) {
            throw new RuntimeException('PilotAccountsSeeder hanya untuk environment pilot dengan storage dan SQLite pilot yang terisolasi.');
        }
        $credentialsPath = storage_path('credentials.json');
        if (is_file($credentialsPath)) {
            $accounts = json_decode(file_get_contents($credentialsPath), true, flags: JSON_THROW_ON_ERROR);
            foreach ($accounts as $account) {
                $user = User::where('email', $account['email'])->first();
                if (! $user || ! Hash::check($account['password'], $user->password) || ! $user->hasRole($account['role'])) {
                    throw new RuntimeException('Kredensial pilot tidak cocok. Akun yang ada tidak diubah.');
                }
            }
            $this->command?->info('Akun pilot sudah tersedia; password tidak direset.');

            return;
        }
        if (User::exists()) {
            throw new RuntimeException('Database pilot sudah berisi akun. Seeder tidak akan mengganti akun atau password.');
        }
        $accounts = [];
        try {
            DB::transaction(function () use (&$accounts, $credentialsPath): void {
                (new AcademyRolesSeeder)->run();
                foreach (['admin' => 'Admin Pilot', 'reviewer' => 'Reviewer Pilot', 'user' => 'Peserta Pilot'] as $role => $name) {
                    $email = ($role === 'user' ? 'peserta' : $role).'@finance-school.test';
                    $password = Str::random(32);
                    $user = User::create([
                        'name' => $name, 'email' => $email, 'password' => Hash::make($password),
                        'status' => User::STATUS_ACTIVE, 'email_verified_at' => now(), 'two_factor_enabled' => false,
                    ]);
                    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());
                    $accounts[] = ['role' => $role, 'name' => $name, 'email' => $email, 'password' => $password];
                }
                if (file_put_contents($credentialsPath, json_encode($accounts, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) === false || ! chmod($credentialsPath, 0600)) {
                    throw new RuntimeException('Kredensial pilot gagal disimpan secara privat.');
                }
            });
        } catch (Throwable $exception) {
            if (is_file($credentialsPath)) {
                unlink($credentialsPath);
            }
            throw $exception;
        }
        $this->command?->info('Tiga akun pilot dibuat. Kredensial privat: '.$credentialsPath);
    }
}
