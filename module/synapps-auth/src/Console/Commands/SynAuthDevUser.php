<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class SynAuthDevUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synauth:dev-user';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create Developer User';

    public function handle(): int
    {
        // Check if synapps directory exists
        if (! is_dir(synapps_path())) {
            $this->components->error('SynApps directory not found. Please run `php artisan synapse:setup` first.');

            return 1;
        }

        /** @var User|null $devUser */
        $devUser = User::whereHas('roles', function ($query) {
            $query->where('slug', 'dev');
        })->first();

        $this->components->info($devUser ? 'Dev User Update' : 'Dev User Setup');
        $this->newLine();

        $devName = text(
            label: 'Dev user name',
            default: $devUser->name ?? 'Developer',
            required: true,
        );

        $devEmail = text(
            label: 'Dev user email',
            default: $devUser->email ?? '',
            required: true,
            validate: fn ($value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Invalid email address',
        );

        $devUsername = text(
            label: 'Dev user username',
            default: $devUser->username ?? 'vmdev',
            required: true,
            validate: fn ($value) => preg_match('/^[a-zA-Z0-9._-]+$/', $value) && strlen($value) >= 3
                ? null
                : 'Username must be at least 3 characters and contain only letters, numbers, dots, underscores, and dashes',
        );

        $devPassword = password(
            label: $devUser ? 'Dev user password (leave blank to keep current)' : 'Dev user password',
            required: ! $devUser,
            validate: function ($value) {
                if ($value === '') {
                    return null;
                }
                if (strlen($value) < 8) {
                    return 'Password must be at least 8 characters';
                }
                if (! preg_match('/[A-Z]/', $value) || ! preg_match('/[a-z]/', $value)) {
                    return 'Password must contain both uppercase and lowercase letters';
                }
                if (! preg_match('/[0-9]/', $value)) {
                    return 'Password must contain at least one number';
                }
                if (! preg_match('/[^a-zA-Z0-9]/', $value)) {
                    return 'Password must contain at least one symbol';
                }

                return null;
            },
        );

        if ($devPassword !== '') {
            password(
                label: 'Confirm dev user password',
                required: true,
                validate: fn ($value) => $value === $devPassword ? null : 'Password confirmation does not match',
            );
        }

        $this->components->info('Seeding');
        $this->call('db:seed', [
            '--class' => '\\VmEngine\\SynAuth\\Database\\Seeders\\SynAuthSeeder',
            '--force' => true,
        ]);

        $attributes = [
            'name' => $devName,
            'email' => $devEmail,
            'username' => $devUsername,
        ];
        if ($devPassword !== '') {
            $attributes['password'] = $devPassword;
        }

        if ($devUser) {
            $this->components->info('Updating dev user...');
            $devUser->fill($attributes);
            $devUser->save();
        } else {
            $this->components->info('Creating dev user...');

            /** @var User $devUser */
            $devUser = User::create($attributes);
            $devUser->email_verified_at = now();
            $devUser->save();

            // Assign dev role
            /** @var Role|null $devRole */
            $devRole = Role::where('slug', 'dev')->first();
            if ($devRole) {
                $devUser->roles()->attach($devRole->id);
                $this->components->info('Dev role assigned to user.');
            }
        }

        $this->components->info('Developer user '.($devUser->wasRecentlyCreated ? 'created' : 'updated').' successfully!');

        return 0;
    }
}
