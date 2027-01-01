<?php

namespace Totyadev\FilamentGeoAccess\Http\Middleware;

/**
 * Variant added to a Filament panel by GeoAccessPlugin::protectPanel().
 * It ignores the "except" list, so the panel's own Livewire requests
 * are checked too.
 */
class RestrictPanelByCountry extends RestrictByCountry
{
    protected bool $respectExceptions = false;
}
