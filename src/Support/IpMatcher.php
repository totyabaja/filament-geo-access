<?php

namespace Totyadev\FilamentGeoAccess\Support;

class IpMatcher
{
    /** A single IPv4/IPv6 address or a CIDR range (e.g. 192.168.0.0/24). */
    public static function isValidRule(string $rule): bool
    {
        $rule = trim($rule);

        if (! str_contains($rule, '/')) {
            return filter_var($rule, FILTER_VALIDATE_IP) !== false;
        }

        [$address, $bits] = explode('/', $rule, 2);

        if (filter_var($address, FILTER_VALIDATE_IP) === false || ! ctype_digit($bits)) {
            return false;
        }

        return (int) $bits <= (str_contains($address, ':') ? 128 : 32);
    }

    /**
     * @param  array<string>  $rules
     */
    public static function matchesAny(string $ip, array $rules): bool
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && self::matches($ip, $rule)) {
                return true;
            }
        }

        return false;
    }

    public static function matches(string $ip, string $rule): bool
    {
        $rule = trim($rule);

        if (! self::isValidRule($rule) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        $ipBin = inet_pton($ip);

        if (! str_contains($rule, '/')) {
            return $ipBin === inet_pton($rule);
        }

        [$address, $bits] = explode('/', $rule, 2);
        $netBin = inet_pton($address);
        $bits = (int) $bits;

        if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
            return false; // IPv4 rule vs IPv6 address or the other way round
        }

        $fullBytes = intdiv($bits, 8);
        $restBits = $bits % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($netBin, 0, $fullBytes)) {
            return false;
        }

        if ($restBits === 0) {
            return true;
        }

        $mask = 0xFF << (8 - $restBits) & 0xFF;

        return (ord($ipBin[$fullBytes]) & $mask) === (ord($netBin[$fullBytes]) & $mask);
    }

    /** Public, routable address? Private and reserved ranges have no country. */
    public static function isPublic(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
