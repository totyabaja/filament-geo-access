# Filament Geo Access

Choose on a settings page which **European countries** may reach your Laravel application. Visitors from everywhere else get a "not available in your country" page.

- Works with **Filament 4 and Filament 5** (one codebase)
- Built for **plain shared hosting**: no cron, no shell, no queue, no database table, no PHP extension
- Country lookup from a local GeoIP file read with pure PHP – no third-party API call per visitor
- The GeoIP file is downloaded with one button in the panel (or uploaded by FTP)
- Lock-out protection: the admin panel is not restricted unless you ask for it
- English and Hungarian translations (country names follow the app locale)

Magyar leírás: [README.hu.md](README.hu.md)

## Requirements

PHP 8.2+, Laravel 11.28+, Filament 4.x or 5.x.

## Installation

```bash
composer require totyadev/filament-geo-access
```

Register the plugin in your panel provider:

```php
use Totyadev\FilamentGeoAccess\GeoAccessPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(GeoAccessPlugin::make());
}
```

Then, in the panel:

1. Open **Country access**.
2. Press **Download / update GeoIP database** (once; repeat every month or two).
3. Tick the allowed countries (there are *EU* and *EEA* shortcuts), switch the restriction on, save.

No migration and no `vendor:publish` is needed.

### Shared hosting without SSH

Run `composer require` on your own machine and upload the project (with the `vendor` folder) as usual. The plugin only needs the `storage/app` folder to be writable, which Laravel requires anyway. It creates:

| File | Content |
| --- | --- |
| `storage/app/geo-access/settings.json` | the saved settings |
| `storage/app/geo-access/country.mmdb` | the GeoIP database |

If your host blocks outgoing HTTP requests, download *IP to Country Lite (MMDB)* from [db-ip.com](https://db-ip.com/db/download/ip-to-country-lite), unpack it and upload it as `storage/app/geo-access/country.mmdb`. A MaxMind GeoLite2-Country file works too.

## What is restricted

By default the check is added to Laravel's `web` middleware group, so it covers your public site. Filament panels have their own middleware stack and are **not** restricted, so you cannot lock yourself out.

To restrict the panel (login page included) as well:

```php
->plugin(GeoAccessPlugin::make()->protectPanel())
```

With `protectPanel()` the settings page refuses to save settings that would shut out the person saving them.

To protect only some routes, set `'groups' => []` in the config and use the `geo.access` middleware alias:

```php
Route::middleware('geo.access')->group(function () {
    // ...
});
```

## Plugin options

```php
GeoAccessPlugin::make()
    ->protectPanel()                                   // also restrict this panel
    ->authorize(fn () => auth()->user()->is_admin)     // who may open the settings page
    ->navigationGroup('Settings')
    ->navigationIcon('heroicon-o-globe-europe-africa')
    ->navigationLabel('Country access')
    ->navigationSort(90)
    ->registerNavigation(true);
```

Without `authorize()` every user of the panel can open the settings page.

## Configuration

Optional: `php artisan vendor:publish --tag=geo-access-config`

| Key | Default | Meaning |
| --- | --- | --- |
| `enabled` (`GEO_ACCESS_ENABLED`) | `true` | Emergency switch, see below |
| `driver` (`GEO_ACCESS_DRIVER`) | `mmdb` | `mmdb`, `header`, `auto`, or your own resolver class |
| `headers` | `['CF-IPCountry']` | Country headers for the `header` / `auto` drivers |
| `mmdb.path` | `storage/app/geo-access/country.mmdb` | GeoIP file |
| `middleware.groups` | `['web']` | Groups the check is added to |
| `middleware.except` | `['up', 'livewire*']` | Paths that are never checked |
| `response.status` | `403` | Status code for blocked visitors (`451` is also common) |
| `response.view` | `geo-access::blocked` | Blade view of the blocked page |
| `extra_countries` / `hidden_countries` | `[]` | Add or hide country codes on the settings page |

**Behind Cloudflare** you can set `GEO_ACCESS_DRIVER=auto`: the `CF-IPCountry` header is used when present, the local file otherwise. Only do this when all traffic goes through Cloudflare, because anyone can send that header to a server they reach directly.

**Behind any proxy or load balancer** Laravel must know the proxy, otherwise every visitor appears to come from the proxy's address. The settings page shows "Your IP address"; if that is not your real public address, configure [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies).

The blocked page and the texts can be customised with `--tag=geo-access-views` and `--tag=geo-access-translations`.

## If you lock yourself out

Any one of these lets everybody in again:

- add `GEO_ACCESS_ENABLED=false` to `.env`
- delete `storage/app/geo-access/settings.json`

Prevention: add your own address under **Always allowed IP addresses**.

## How a visitor is judged

1. Restriction off, no country ticked, or `GEO_ACCESS_ENABLED=false` → allowed.
2. Address on the always-allowed list → allowed.
3. Country known → allowed only if ticked.
4. Country unknown (private address, missing database) → allowed or blocked according to the "country cannot be determined" switch (allowed by default).

## Good to know

- IP geolocation is not exact, and VPN users appear wherever their VPN exits. Treat this as a practical filter, not as a security boundary.
- The free DB-IP Lite database is published monthly. The settings page shows its date; refresh it every month or two. Hosts with cron can schedule `php artisan geo-access:update-database`.
- DB-IP Lite is licensed under CC BY 4.0, which asks for a link back. The blocked page and the settings page contain one ("IP Geolocation by DB-IP"). If you use another database, set `response.attribution` to `false`.

## Using it in code

```php
use Totyadev\FilamentGeoAccess\GeoAccess;

$geo = app(GeoAccess::class);

$geo->countryOf($request->ip(), $request);   // 'HU' or null
$geo->check($request)->allowed;              // bool
```

Own lookup source: implement `Totyadev\FilamentGeoAccess\Resolvers\CountryResolver` and put the class name in `geo-access.driver`.

## Testing

```bash
php tests/smoke.php path/to/country.mmdb
```

## License

MIT – see [LICENSE](LICENSE).
