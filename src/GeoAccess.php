<?php

namespace Totyadev\FilamentGeoAccess;

use Illuminate\Http\Request;
use Totyadev\FilamentGeoAccess\Resolvers\CountryResolver;
use Totyadev\FilamentGeoAccess\Settings\SettingsStore;
use Totyadev\FilamentGeoAccess\Support\IpMatcher;

class GeoAccess
{
    public function __construct(
        protected SettingsStore $settings,
        protected CountryResolver $resolver,
        protected bool $masterSwitch = true,
    ) {
    }

    public function settings(): SettingsStore
    {
        return $this->settings;
    }

    /**
     * Is the restriction actually in force? An empty country list never
     * blocks anybody: it is treated as "not configured yet".
     */
    public function isEnforced(): bool
    {
        return $this->masterSwitch
            && $this->settings->get('enabled') === true
            && $this->settings->get('allowed_countries') !== [];
    }

    public function countryOf(?string $ip, ?Request $request = null): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        return $this->resolver->resolve($ip, $request);
    }

    public function check(Request $request): Decision
    {
        return $this->decide($request->ip(), $request);
    }

    /**
     * Same as check(), but ignores the on/off state: "would this visitor
     * get in if the restriction were switched on with these settings?"
     *
     * @param  array<string, mixed>|null  $settings  candidate settings; null = the saved ones
     */
    public function decide(?string $ip, ?Request $request = null, ?array $settings = null, bool $force = false): Decision
    {
        $settings ??= $this->settings->all();

        if (! $force && ! $this->isEnforced()) {
            return new Decision(true, Decision::DISABLED, $ip);
        }

        if ($ip !== null && IpMatcher::matchesAny($ip, (array) ($settings['allowed_ips'] ?? []))) {
            return new Decision(true, Decision::IP_ALLOWED, $ip);
        }

        $country = $this->countryOf($ip, $request);

        if ($country === null) {
            return ($settings['allow_unknown'] ?? true)
                ? new Decision(true, Decision::UNKNOWN_ALLOWED, $ip)
                : new Decision(false, Decision::UNKNOWN_BLOCKED, $ip);
        }

        return in_array($country, (array) ($settings['allowed_countries'] ?? []), true)
            ? new Decision(true, Decision::COUNTRY_ALLOWED, $ip, $country)
            : new Decision(false, Decision::COUNTRY_BLOCKED, $ip, $country);
    }
}
