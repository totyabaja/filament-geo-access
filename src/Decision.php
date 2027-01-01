<?php

namespace Totyadev\FilamentGeoAccess;

class Decision
{
    public const DISABLED = 'disabled';

    public const IP_ALLOWED = 'ip_allowed';

    public const COUNTRY_ALLOWED = 'country_allowed';

    public const COUNTRY_BLOCKED = 'country_blocked';

    public const UNKNOWN_ALLOWED = 'unknown_allowed';

    public const UNKNOWN_BLOCKED = 'unknown_blocked';

    public function __construct(
        public readonly bool $allowed,
        public readonly string $reason,
        public readonly ?string $ip = null,
        public readonly ?string $country = null,
    ) {
    }
}
