<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets Cloudflare (and browsers) cache pages so traffic spikes hit the edge instead of PHP.
 * The site has no cookies or sessions and ads are loaded client-side, so every visitor
 * gets the same HTML.
 *
 * - Globally (web group): pages show "heute" status computed on the server, so the edge
 *   copy lives until midnight in Germany. Every deploy purges the edge cache
 *   (app:purge-edge-cache at container start), so old HTML never points at removed assets.
 * - Per route, ->middleware('edge-cache:60'): fixed TTL. Used for the countdown pages,
 *   whose live parts run in the browser; a short TTL keeps them from all expiring at
 *   exactly 00:00 on New Year's Eve.
 */
class EdgeCache
{
    private const MAX_EDGE_TTL = 86400;
    private const MAX_BROWSER_TTL = 300;

    public function handle(Request $request, Closure $next, ?string $seconds = null): Response
    {
        // Route-level usage only records the TTL; the global instance writes the header.
        if ($seconds !== null) {
            $request->attributes->set('edge_cache_ttl', max(1, (int)$seconds));

            return $next($request);
        }

        $response = $next($request);

        if (!$this->isCacheable($request, $response)) {
            return $response;
        }

        $edgeTtl = $request->attributes->get('edge_cache_ttl') ?? $this->secondsUntilMidnight();
        $browserTtl = min(self::MAX_BROWSER_TTL, $edgeTtl);

        // stale-if-error: if the origin goes down, the edge may keep serving the last copy for a day.
        $response->headers->set(
            'Cache-Control',
            "public, max-age={$browserTtl}, s-maxage={$edgeTtl}, stale-while-revalidate=60, stale-if-error=86400"
        );

        return $response;
    }

    private function isCacheable(Request $request, Response $response): bool
    {
        return $request->isMethodCacheable()
            && !$request->has('now') // testing override, never cache
            && $response->getStatusCode() === 200
            && !$response->headers->has('Set-Cookie');
    }

    private function secondsUntilMidnight(): int
    {
        $now = Carbon::now('Europe/Berlin');
        $seconds = (int)$now->diffInSeconds($now->copy()->addDay()->startOfDay());

        return max(1, min(self::MAX_EDGE_TTL, $seconds));
    }
}
