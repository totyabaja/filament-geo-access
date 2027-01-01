<?php

namespace Totyadev\FilamentGeoAccess\Resolvers;

use Illuminate\Http\Request;

interface CountryResolver
{
    /**
     * Upper-case ISO 3166-1 alpha-2 country code of the address,
     * or null when it cannot be determined.
     */
    public function resolve(string $ip, ?Request $request = null): ?string;
}
