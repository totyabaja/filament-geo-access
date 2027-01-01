<?php

namespace Totyadev\FilamentGeoAccess\Resolvers;

use Illuminate\Http\Request;
use MaxMind\Db\Reader;
use Throwable;
use Totyadev\FilamentGeoAccess\Support\IpMatcher;

/**
 * Looks the address up in a local MMDB file (DB-IP Lite or MaxMind
 * GeoLite2-Country) with the pure-PHP reader: no extension required.
 */
class MmdbResolver implements CountryResolver
{
    public function __construct(protected string $path)
    {
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isAvailable(): bool
    {
        return is_file($this->path) && is_readable($this->path) && class_exists(Reader::class);
    }

    public function resolve(string $ip, ?Request $request = null): ?string
    {
        if (! IpMatcher::isPublic($ip) || ! $this->isAvailable()) {
            return null;
        }

        try {
            $reader = new Reader($this->path);

            try {
                $record = $reader->get($ip);
            } finally {
                $reader->close();
            }
        } catch (Throwable) {
            return null;
        }

        if (! is_array($record)) {
            return null;
        }

        $code = $record['country']['iso_code']
            ?? $record['registered_country']['iso_code']
            ?? $record['country_code']
            ?? null;

        return is_string($code) && preg_match('/^[A-Za-z]{2}$/', $code) ? strtoupper($code) : null;
    }
}
