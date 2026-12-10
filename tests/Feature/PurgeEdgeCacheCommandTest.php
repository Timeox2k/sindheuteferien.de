<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PurgeEdgeCacheCommandTest extends TestCase
{
    public function test_purges_the_whole_zone_with_the_token(): void
    {
        config(['services.cloudflare.zone_id' => 'zone123', 'services.cloudflare.api_token' => 'secret']);
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'errors' => []])]);

        $this->artisan('app:purge-edge-cache')->assertSuccessful();

        Http::assertSent(fn(Request $request) => $request->url() === 'https://api.cloudflare.com/client/v4/zones/zone123/purge_cache'
            && $request->hasHeader('Authorization', 'Bearer secret')
            && $request['purge_everything'] === true);
    }

    public function test_skips_without_credentials(): void
    {
        config(['services.cloudflare.zone_id' => null, 'services.cloudflare.api_token' => null]);
        Http::fake();

        $this->artisan('app:purge-edge-cache')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_fails_when_cloudflare_rejects_the_purge(): void
    {
        config(['services.cloudflare.zone_id' => 'zone123', 'services.cloudflare.api_token' => 'wrong']);
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false, 'errors' => [['code' => 10000, 'message' => 'Authentication error']]], 403)]);

        $this->artisan('app:purge-edge-cache')->assertFailed();
    }
}
