<?php

namespace Totyadev\FilamentGeoAccess;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Totyadev\FilamentGeoAccess\Console\UpdateDatabaseCommand;
use Totyadev\FilamentGeoAccess\Http\Middleware\RestrictByCountry;
use Totyadev\FilamentGeoAccess\Resolvers\ChainResolver;
use Totyadev\FilamentGeoAccess\Resolvers\CountryResolver;
use Totyadev\FilamentGeoAccess\Resolvers\HeaderResolver;
use Totyadev\FilamentGeoAccess\Resolvers\MmdbResolver;
use Totyadev\FilamentGeoAccess\Settings\SettingsStore;
use Totyadev\FilamentGeoAccess\Support\DatabaseUpdater;

class GeoAccessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/geo-access.php', 'geo-access');

        $this->app->singleton(SettingsStore::class, fn () => new SettingsStore(
            config('geo-access.settings_path') ?: storage_path('app/geo-access/settings.json'),
        ));

        $this->app->singleton(MmdbResolver::class, fn () => new MmdbResolver(static::mmdbPath()));

        $this->app->singleton(HeaderResolver::class, fn () => new HeaderResolver(
            (array) config('geo-access.headers', ['CF-IPCountry']),
        ));

        $this->app->singleton(CountryResolver::class, function ($app) {
            $driver = (string) config('geo-access.driver', 'mmdb');

            return match (true) {
                $driver === 'header' => $app->make(HeaderResolver::class),
                $driver === 'auto' => new ChainResolver($app->make(HeaderResolver::class), $app->make(MmdbResolver::class)),
                $driver !== 'mmdb' && class_exists($driver) => $app->make($driver),
                default => $app->make(MmdbResolver::class),
            };
        });

        $this->app->singleton(DatabaseUpdater::class, fn () => new DatabaseUpdater(
            static::mmdbPath(),
            (string) config('geo-access.mmdb.download_url'),
            (int) config('geo-access.mmdb.timeout', 120),
        ));

        $this->app->singleton(GeoAccess::class, fn ($app) => new GeoAccess(
            $app->make(SettingsStore::class),
            $app->make(CountryResolver::class),
            filter_var(config('geo-access.enabled', true), FILTER_VALIDATE_BOOL),
        ));
    }

    public function boot(Router $router): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'geo-access');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'geo-access');

        $router->aliasMiddleware('geo.access', RestrictByCountry::class);

        foreach ((array) config('geo-access.middleware.groups', ['web']) as $group) {
            $router->pushMiddlewareToGroup($group, RestrictByCountry::class);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([UpdateDatabaseCommand::class]);

            $this->publishes([
                __DIR__ . '/../config/geo-access.php' => config_path('geo-access.php'),
            ], 'geo-access-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/geo-access'),
            ], 'geo-access-views');

            $this->publishes([
                __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/geo-access'),
            ], 'geo-access-translations');
        }
    }

    public static function mmdbPath(): string
    {
        return config('geo-access.mmdb.path') ?: storage_path('app/geo-access/country.mmdb');
    }
}
