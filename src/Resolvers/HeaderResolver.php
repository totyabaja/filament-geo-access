<?php

namespace Totyadev\FilamentGeoAccess\Resolvers;

use Illuminate\Http\Request;

/**
 * Reads the country from a header set by a CDN or reverse proxy
 * (Cloudflare: CF-IPCountry).
 */
class HeaderResolver implements CountryResolver
{
    /**
     * @param  array<string>  $headers
     */
    public function __construct(protected array $headers = ['CF-IPCountry'])
    {
    }

    public function resolve(string $ip, ?Request $request = null): ?string
    {
        if ($request === null) {
            return null;
        }

        foreach ($this->headers as $header) {
            $value = strtoupper(trim((string) $request->header($header, '')));

            // XX = unknown, T1 = Tor exit node (Cloudflare conventions)
            if (preg_match('/^[A-Z]{2}$/', $value) && $value !== 'XX') {
                return $value;
            }
        }

        return null;
    }
}
