<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Services\AcademyUserProvisioner;

#[Signature('academy:user
    {email? : Email akun baru}
    {--name= : Nama akun baru}
    {--role= : dev (webdev), super-admin (super), admin, instructor (teacher, author), student, reviewer, atau finance}
    {--defaults : Siapkan akun WebDev, Super Admin, Platform Admin, Instructor, dan Student}')]
#[Description('Membuat akun Finance School secara interaktif berdasarkan role')]
class CreateAcademyUser extends Command
{
    private const array DEFAULT_ROLES = [
        'dev' => 'WebDev',
        'super-admin' => 'Super Admin',
        'admin' => 'Platform Admin',
        'instructor' => 'Instructor',
        'user' => 'Student',
    ];

    private const array ROLE_LABELS = self::DEFAULT_ROLES + [
        'reviewer' => 'Reviewer',
        'finance' => 'Finance Operator',
    ];

    private const array ROLE_ALIASES = [
        'webdev' => 'dev',
        'super' => 'super-admin',
        'teacher' => 'instructor',
        'author' => 'instructor',
        'student' => 'user',
    ];

    public function handle(AcademyUserProvisioner $provisioner): int
    {
        if ($this->option('defaults') && ! $this->laravel->environment('local', 'testing')) {
            $this->error('Default accounts are limited to the local environment.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Jalankan secara interaktif untuk memasukkan password tersembunyi.');

            return self::FAILURE;
        }

        try {
            $accounts = $this->option('defaults') ? $this->defaultAccounts($provisioner) : [$this->singleAccount($provisioner)];
            if ($accounts === []) {
                $this->info('Tidak ada akun yang dipilih.');

                return self::SUCCESS;
            }

            $provisioner->create($accounts);
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $this->table(['Name', 'Email', 'Role'], array_map(fn (array $account) => [
            $account['name'], $account['email'], self::ROLE_LABELS[$account['role']],
        ], $accounts));
        $this->info('Akun dibuat. Verifikasi email dan OTP mengikuti pengaturan login yang berlaku.');

        return self::SUCCESS;
    }

    /** @return array{email: string, name: string, role: string, password_hash: string} */
    private function singleAccount(AcademyUserProvisioner $provisioner): array
    {
        $selection = $this->option('role') ?? $this->choice('Role', array_keys(self::ROLE_LABELS));
        $selection = Str::lower(trim((string) $selection));
        $role = self::ROLE_ALIASES[$selection] ?? $selection;
        if (! isset(self::ROLE_LABELS[$role])) {
            throw ValidationException::withMessages(['role' => 'Role tidak dikenal. Lihat pilihan di php artisan academy:user --help.']);
        }

        $email = (string) ($this->argument('email') ?? $this->ask('Email'));
        $name = (string) ($this->option('name') ?? $this->ask('Name', self::ROLE_LABELS[$role]));

        return $this->withPassword($provisioner, $provisioner->identity($email, $name), $role);
    }

    /** @return list<array{email: string, name: string, role: string, password_hash: string}> */
    private function defaultAccounts(AcademyUserProvisioner $provisioner): array
    {
        if ($this->argument('email') !== null || $this->option('name') !== null || $this->option('role') !== null) {
            throw ValidationException::withMessages(['defaults' => 'Gunakan --defaults tanpa argumen email, --name, atau --role.']);
        }

        $accounts = [];
        foreach (self::DEFAULT_ROLES as $role => $label) {
            $email = trim((string) $this->ask("Email {$label} (kosongkan untuk melewati)"));
            if ($email === '') {
                continue;
            }

            $identity = $provisioner->identity($email, $label);
            if (isset($accounts[$identity['email']])) {
                throw ValidationException::withMessages(['email' => "Email {$identity['email']} sudah dipilih untuk akun lain."]);
            }

            $accounts[$identity['email']] = $this->withPassword($provisioner, $identity, $role);
        }

        return array_values($accounts);
    }

    /**
     * @param  array{email: string, name: string}  $identity
     * @return array{email: string, name: string, role: string, password_hash: string}
     */
    private function withPassword(AcademyUserProvisioner $provisioner, array $identity, string $role): array
    {
        $password = $this->secret('Password (minimal 12 karakter)', fallback: false);
        $confirmation = $this->secret('Confirm password', fallback: false);

        return [...$identity, 'role' => $role, 'password_hash' => $provisioner->passwordHash($password, $confirmation)];
    }
}
