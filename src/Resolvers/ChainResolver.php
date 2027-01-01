<?php

namespace Totyadev\FilamentGeoAccess\Resolvers;

use Illuminate\Http\Request;

/** Asks each resolver in turn and returns the first answer. */
class ChainResolver implements CountryResolver
{
    /** @var array<CountryResolver> */
    protected array $resolvers;

    public function __construct(CountryResolver ...$resolvers)
    {
        $this->resolvers = $resolvers;
    }

    public function resolve(string $ip, ?Request $request = null): ?string
    {
        foreach ($this->resolvers as $resolver) {
            if ($country = $resolver->resolve($ip, $request)) {
                return $country;
            }
        }

        return null;
    }
}
