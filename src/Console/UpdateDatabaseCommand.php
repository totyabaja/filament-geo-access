<?php

namespace Totyadev\FilamentGeoAccess\Console;

use Illuminate\Console\Command;
use Throwable;
use Totyadev\FilamentGeoAccess\Support\DatabaseUpdater;

/**
 * Optional: for hosts that do offer cron. Everything this command does is
 * also available from the button on the settings page.
 */
class UpdateDatabaseCommand extends Command
{
    protected $signature = 'geo-access:update-database';

    protected $description = 'Download the latest free GeoIP country database (DB-IP Lite)';

    public function handle(DatabaseUpdater $updater): int
    {
        try {
            $url = $updater->update();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("GeoIP database updated from {$url}");
        $this->line($updater->path());

        return self::SUCCESS;
    }
}
