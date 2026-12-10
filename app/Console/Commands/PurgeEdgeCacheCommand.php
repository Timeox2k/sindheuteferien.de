<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Empties Cloudflare's cache for the whole zone. Runs at every container start
 * (docker/entrypoint.d/60-purge-edge-cache.sh), because pages stay at the edge until
 * midnight and an old copy would point at Vite assets the new image no longer has.
 */
class PurgeEdgeCacheCommand extends Command
{
    protected $signature = 'app:purge-edge-cache';

    protected $description = 'Purge everything from the Cloudflare edge cache (CLOUDFLARE_ZONE_ID + CLOUDFLARE_API_TOKEN)';

    public function handle(): int
    {
        $zoneId = config('services.cloudflare.zone_id');
        $apiToken = config('services.cloudflare.api_token');

        if (blank($zoneId) || blank($apiToken)) {
            $this->warn('CLOUDFLARE_ZONE_ID or CLOUDFLARE_API_TOKEN is not set, edge cache not purged.');

            return self::SUCCESS;
        }

        $response = Http::timeout(10)
            ->withToken($apiToken)
            ->post("https://api.cloudflare.com/client/v4/zones/{$zoneId}/purge_cache", ['purge_everything' => true]);

        if ($response->failed() || $response->json('success') !== true) {
            $this->error("Cloudflare purge failed ({$response->status()}): " . json_encode($response->json('errors')));

            return self::FAILURE;
        }

        $this->info('Cloudflare edge cache purged.');

        return self::SUCCESS;
    }
}
