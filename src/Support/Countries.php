<?php

namespace Totyadev\FilamentGeoAccess\Support;

class Countries
{
    /** ISO 3166-1 alpha-2 => English name (fallback when ext-intl is missing). */
    public const EUROPE = [
        'AL' => 'Albania', 'AD' => 'Andorra', 'AT' => 'Austria', 'BY' => 'Belarus',
        'BE' => 'Belgium', 'BA' => 'Bosnia and Herzegovina', 'BG' => 'Bulgaria',
        'HR' => 'Croatia', 'CY' => 'Cyprus', 'CZ' => 'Czechia', 'DK' => 'Denmark',
        'EE' => 'Estonia', 'FO' => 'Faroe Islands', 'FI' => 'Finland', 'FR' => 'France',
        'DE' => 'Germany', 'GI' => 'Gibraltar', 'GR' => 'Greece', 'GG' => 'Guernsey',
        'HU' => 'Hungary', 'IS' => 'Iceland', 'IE' => 'Ireland', 'IM' => 'Isle of Man',
        'IT' => 'Italy', 'JE' => 'Jersey', 'XK' => 'Kosovo', 'LV' => 'Latvia',
        'LI' => 'Liechtenstein', 'LT' => 'Lithuania', 'LU' => 'Luxembourg', 'MT' => 'Malta',
        'MD' => 'Moldova', 'MC' => 'Monaco', 'ME' => 'Montenegro', 'NL' => 'Netherlands',
        'MK' => 'North Macedonia', 'NO' => 'Norway', 'PL' => 'Poland', 'PT' => 'Portugal',
        'RO' => 'Romania', 'RU' => 'Russia', 'SM' => 'San Marino', 'RS' => 'Serbia',
        'SK' => 'Slovakia', 'SI' => 'Slovenia', 'ES' => 'Spain', 'SE' => 'Sweden',
        'CH' => 'Switzerland', 'TR' => 'Türkiye', 'UA' => 'Ukraine',
        'GB' => 'United Kingdom', 'VA' => 'Vatican City', 'AX' => 'Åland Islands',
    ];

    public const EU = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE',
        'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
    ];

    /** European Economic Area = EU + Iceland, Liechtenstein, Norway. */
    public const EEA = [...self::EU, 'IS', 'LI', 'NO'];

    /**
     * Codes offered on the settings page.
     *
     * @param  array<string>  $extra
     * @param  array<string>  $hidden
     * @return array<string>
     */
    public static function codes(array $extra = [], array $hidden = []): array
    {
        $codes = array_merge(array_keys(self::EUROPE), self::normalize($extra));

        return array_values(array_diff(array_unique($codes), self::normalize($hidden)));
    }

    /**
     * code => localized name, sorted by name.
     *
     * @param  array<string>  $extra
     * @param  array<string>  $hidden
     * @return array<string, string>
     */
    public static function options(?string $locale = null, array $extra = [], array $hidden = []): array
    {
        $options = [];

        foreach (self::codes($extra, $hidden) as $code) {
            $options[$code] = self::name($code, $locale) . ' (' . $code . ')';
        }

        if (class_exists(\Collator::class) && $locale) {
            (new \Collator($locale))->asort($options);
        } else {
            asort($options, SORT_STRING | SORT_FLAG_CASE);
        }

        return $options;
    }

    public static function name(string $code, ?string $locale = null): string
    {
        $code = strtoupper($code);

        if ($locale && function_exists('locale_get_display_region')) {
            $name = locale_get_display_region('-' . $code, $locale);

            // intl returns the bare code when it does not know the region
            if (is_string($name) && $name !== '' && strtoupper($name) !== $code) {
                return $name;
            }
        }

        return self::EUROPE[$code] ?? $code;
    }

    /**
     * @param  array<mixed>  $codes
     * @return array<string>
     */
    public static function normalize(array $codes): array
    {
        $clean = [];

        foreach ($codes as $code) {
            if (is_string($code) && preg_match('/^[A-Za-z]{2}$/', trim($code))) {
                $clean[] = strtoupper(trim($code));
            }
        }

        return array_values(array_unique($clean));
    }
}
