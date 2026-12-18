<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Services\AcademyUserProvisioner;

#[Signature('academy:admin {email : Email akun baru} {--name= : Nama administrator}')]
#[Description('Membuat admin academy baru tanpa password demo atau mengubah akun lama')]
class CreateAcademyAdmin extends Command
{
    public function handle(AcademyUserProvisioner $provisioner): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan secara interaktif untuk memasukkan password tersembunyi.');

            return self::FAILURE;
        }

        try {
            $identity = $provisioner->identity(
                (string) $this->argument('email'),
                (string) ($this->option('name') ?: $this->ask('Nama administrator')),
            );
            $password = $this->secret('Password administrator (minimal 12 karakter)', fallback: false);
            $confirmation = $this->secret('Ulangi password administrator', fallback: false);
            $provisioner->create([[
                ...$identity,
                'role' => 'admin',
                'password_hash' => $provisioner->passwordHash($password, $confirmation),
            ]], 'academy.admin.created');
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }

        $this->info('Admin dibuat. Email tetap perlu diverifikasi; OTP admin aktif. Tidak ada email yang dikirim oleh command ini.');

        return self::SUCCESS;
    }
}
