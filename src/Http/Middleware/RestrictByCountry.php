<?php

namespace Totyadev\FilamentGeoAccess\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Totyadev\FilamentGeoAccess\Decision;
use Totyadev\FilamentGeoAccess\GeoAccess;

class RestrictByCountry
{
    /** Honour the "except" path list from the config file. */
    protected bool $respectExceptions = true;

    public function __construct(protected GeoAccess $geo)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->attributes->get('geo_access.checked') === true) {
            return $next($request);
        }

        if ($this->respectExceptions && $this->isExcepted($request)) {
            return $next($request);
        }

        $decision = $this->geo->check($request);

        if ($decision->allowed) {
            $request->attributes->set('geo_access.checked', true);

            return $next($request);
        }

        return $this->deny($request, $decision);
    }

    protected function isExcepted(Request $request): bool
    {
        $patterns = (array) config('geo-access.middleware.except', []);

        return $patterns !== [] && $request->is(...$patterns);
    }

    protected function deny(Request $request, Decision $decision): Response
    {
        $settings = $this->geo->settings();
        $status = (int) config('geo-access.response.status', 403);
        $message = $settings->get('blocked_message') ?: __('geo-access::geo-access.blocked.message');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        $redirect = $settings->get('redirect_url');

        // never redirect to the page we are standing on: that would loop forever
        if ($redirect && $request->isMethod('GET') && rtrim($request->url(), '/') !== rtrim(strtok($redirect, '?#'), '/')) {
            return redirect()->away($redirect);
        }

        return response()
            ->view(config('geo-access.response.view', 'geo-access::blocked'), [
                'message' => $message,
                'country' => $decision->country,
                'status' => $status,
                'attribution' => (bool) config('geo-access.response.attribution', true)
                    && config('geo-access.driver') !== 'header',
            ], $status)
            ->header('Cache-Control', 'no-store, private');
    }
}
