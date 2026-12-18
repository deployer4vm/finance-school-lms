<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use RuntimeException;
use VmEngine\SynAuth\Services\GeoIpDatabaseUpdater;

class GeoIpUpdateCommand extends Command
{
    /** @var string */
    protected $signature = 'synauth:geoip-update';

    /** @var string */
    protected $description = 'Download the latest MaxMind GeoLite2 country database used for sign-in locations';

    public function handle(GeoIpDatabaseUpdater $updater): int
    {
        try {
            $updater->update();
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('GeoLite2-Country database updated.');

        return self::SUCCESS;
    }
}
