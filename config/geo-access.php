<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Emergency switch
    |--------------------------------------------------------------------------
    | GEO_ACCESS_ENABLED=false in .env turns every check off, whatever was
    | saved on the settings page. Use it if you ever lock yourself out.
    */
    'enabled' => env('GEO_ACCESS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | How the visitor's country is determined
    |--------------------------------------------------------------------------
    | "mmdb"   - local GeoIP file read with pure PHP (default; shared hosting)
    | "header" - country header set by a CDN / proxy (e.g. Cloudflare)
    | "auto"   - header when present, otherwise the local file
    | or the class name of your own CountryResolver implementation.
    |
    | Only use "header" / "auto" when ALL traffic passes through the proxy,
    | otherwise visitors could send the header themselves.
    */
    'driver' => env('GEO_ACCESS_DRIVER', 'mmdb'),

    'headers' => ['CF-IPCountry'],

    /*
    |--------------------------------------------------------------------------
    | Local GeoIP database (MMDB)
    |--------------------------------------------------------------------------
    | Any country-level MMDB works: DB-IP Lite (free, no registration) or
    | MaxMind GeoLite2-Country. "path" null = storage/app/geo-access/country.mmdb
    | The file can be downloaded with the button on the settings page, or
    | uploaded by FTP.
    */
    'mmdb' => [
        'path' => env('GEO_ACCESS_MMDB_PATH'),
        'download_url' => 'https://download.db-ip.com/free/dbip-country-lite-{year}-{month}.mmdb.gz',
        'timeout' => 120,
        // the settings page shows a warning when the file is older than this
        'stale_after_days' => 45,
    ],

    /*
    |--------------------------------------------------------------------------
    | Settings file
    |--------------------------------------------------------------------------
    | The settings page stores its values in a small JSON file, so no
    | migration is needed. null = storage/app/geo-access/settings.json
    */
    'settings_path' => env('GEO_ACCESS_SETTINGS_PATH'),

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    | "groups": middleware groups the check is added to automatically.
    | Use [] to register it yourself (alias: "geo.access").
    | "except": request paths that are never checked.
    */
    'middleware' => [
        'groups' => ['web'],
        'except' => [
            'up',
            'livewire*',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Response for blocked visitors
    |--------------------------------------------------------------------------
    */
    'response' => [
        'status' => 403,
        'view' => 'geo-access::blocked',
        // DB-IP Lite is free under CC BY 4.0, which asks for a link back
        // on pages that use its data. Switch off if you use another database.
        'attribution' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Countries offered on the settings page
    |--------------------------------------------------------------------------
    | Extra ISO 3166-1 alpha-2 codes to offer in addition to the built-in
    | European list, and codes to hide from it.
    */
    'extra_countries' => [],
    'hidden_countries' => [],

];
