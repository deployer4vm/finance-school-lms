<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Commerce\Services\CheckoutCatalog;
use SynApps\Modules\Commerce\Services\PaymentHubSettings;
use Throwable;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

#[Signature('academy:release:check {--profile=free : free or paid}')]
#[Description('Check Finance School production prerequisites without changing data')]
class CheckFinanceSchoolRelease extends Command
{
    public function handle(Migrator $migrator, PaymentHubSettings $hub, CheckoutCatalog $catalog): int
    {
        $profile = $this->option('profile');
        if (! in_array($profile, ['free', 'paid'], true)) {
            $this->error('Select the free or paid release profile.');

            return self::FAILURE;
        }

        $url = parse_url((string) config('app.url'));
        $host = strtolower($url['host'] ?? '');
        $secureUrl = ($url['scheme'] ?? null) === 'https' && $host !== ''
            && $host !== 'localhost' && ! str_ends_with($host, '.test') && ! str_ends_with($host, '.localhost');
        $mail = (string) config('mail.default');
        $sender = (string) config('mail.from.address');
        $checks = [
            'Production environment' => $this->laravel->isProduction(),
            'Debug output disabled' => config('app.debug') === false,
            'HTTPS application URL' => $secureUrl,
            'Valid application encryption key' => $this->hasAppKey(),
            'Secure session cookies' => config('session.secure') === true && config('session.http_only') === true,
            'Durable session driver' => in_array(config('session.driver'), ['database', 'redis', 'file'], true),
            'MySQL or MariaDB connection' => in_array(config('database.connections.'.config('database.default').'.driver'), ['mysql', 'mariadb'], true),
            'Private files outside the document root' => $this->privateStorage(),
            'Frontend build assets present' => $this->hasBuiltAssets(),
            'Production mailer and sender configured' => in_array($mail, ['smtp', 'ses', 'postmark', 'resend', 'mailgun'], true)
                && filter_var($sender, FILTER_VALIDATE_EMAIL) !== false
                && preg_match('/(?:@example\.(?:com|net|org)|\.(?:test|invalid|example))$/iD', $sender) !== 1,
            'Durable queue connection configured' => in_array(config('queue.default'), ['database', 'redis', 'sqs'], true),
            'Staff login protections configured' => config('synapps.auth.features.email_verification') === true
                && config('synapps.auth.features.two_factor') === true
                && config('synapps.auth.security.require_2fa_for_dev') === true,
            'Production payment mode' => $profile === 'paid'
                ? $hub->sells() && Route::has('api.commerce.payment-hub.events')
                : config('finance_payment_hub.enabled') === false,
        ] + $this->databaseChecks($migrator, $profile, $catalog);

        $this->table(['Release check', 'Status'], collect($checks)->map(
            fn (bool $passed, string $label): array => [$label, $passed ? 'Pass' : 'Blocked'],
        )->values()->all());

        if (in_array(false, $checks, true)) {
            $this->error('Release checks are blocked.');

            return self::FAILURE;
        }

        $this->info('Configuration checks passed. Run the target-environment smoke tests before release.');

        return self::SUCCESS;
    }

    private function databaseChecks(Migrator $migrator, string $profile, CheckoutCatalog $catalog): array
    {
        $checks = [
            'Database responds' => false,
            'No pending migrations' => false,
            'Developer and Owner accounts available' => false,
            'Active staff have verified email and 2FA' => false,
            'No local demo accounts or course fixtures' => false,
            'At least one published, purchasable offer' => false,
        ];

        try {
            DB::connection()->getPdo();
            $checks['Database responds'] = true;
            if (! $migrator->repositoryExists()) {
                return $checks;
            }

            $files = $migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]);
            $checks['No pending migrations'] = $files !== [] && array_diff(array_keys($files), $migrator->getRepository()->getRan()) === [];
            if (! $checks['No pending migrations']) {
                return $checks;
            }

            $staff = User::where('status', User::STATUS_ACTIVE)->whereHas('roles', fn ($roles) => $roles->where('can_access_backend', true));
            $checks['Developer and Owner accounts available'] = Role::whereIn('slug', ['dev', 'super-admin'])
                ->whereHas('users', fn ($users) => $users->where('status', User::STATUS_ACTIVE)->whereNotNull('email_verified_at'))->count() === 2;
            $checks['Active staff have verified email and 2FA'] = ! (clone $staff)
                ->where(fn ($users) => $users->whereNull('email_verified_at')->orWhere('two_factor_enabled', false)->orWhereNull('two_factor_enabled'))
                ->exists();
            $checks['No local demo accounts or course fixtures'] = ! User::where('email', 'like', '%@finance-school.test')->exists()
                && ! Course::whereIn('slug', ['demo-menyusun-anggaran-bulanan', 'demo-menyiapkan-dana-darurat', 'demo-simulasi-satu-bulan'])->exists();

            $checks['At least one published, purchasable offer'] = $catalog->hasAvailableProduct($profile === 'paid');
        } catch (Throwable) {
            $checks['Database checks completed'] = false;
        }

        return $checks;
    }

    private function hasAppKey(): bool
    {
        $key = (string) config('app.key');
        $key = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;

        return is_string($key) && Encrypter::supported($key, (string) config('app.cipher'));
    }

    private function privateStorage(): bool
    {
        $root = realpath((string) config('filesystems.disks.local.root'));
        $public = realpath(public_path());

        if ($root === false || $public === false || ! is_dir($root) || ! is_writable($root)) {
            return false;
        }

        if ($this->inside($root, $public) || $this->inside($public, $root)) {
            return false;
        }

        foreach ([(string) config('filesystems.disks.public.root'), public_path('storage')] as $location) {
            $exposed = $location !== '' ? realpath($location) : false;
            if ($exposed !== false && ($this->inside($root, $exposed) || $this->inside($exposed, $root))) {
                return false;
            }
        }

        return true;
    }

    private function inside(string $path, string $parent): bool
    {
        $normalize = static function (string $value): string {
            $value = rtrim(str_replace('\\', '/', $value), '/');

            return DIRECTORY_SEPARATOR === '\\' ? strtolower($value) : $value;
        };

        return str_starts_with($normalize($path).'/', $normalize($parent).'/');
    }

    private function hasBuiltAssets(): bool
    {
        $root = public_path('build');
        if (! is_file($root.'/manifest.json')) {
            return false;
        }

        $manifest = json_decode((string) file_get_contents($root.'/manifest.json'), true);
        foreach ([
            'resources/css/base.css', 'resources/css/frontend.css', 'resources/css/app.css', 'resources/css/guest.css',
            'resources/js/base.js', 'resources/js/frontend.js', 'resources/js/app.js', 'resources/js/guest.js',
        ] as $entry) {
            $asset = $manifest[$entry]['file'] ?? null;
            if (! is_string($asset) || ! is_file($root.'/'.$asset)) {
                return false;
            }
        }

        return is_file($root.'/tinymce/tinymce/tinymce.min.js')
            && is_file($root.'/tinymce/tinymce/license.md')
            && is_file($root.'/tinymce/tinymce/plugins/media/plugin.min.js');
    }
}
