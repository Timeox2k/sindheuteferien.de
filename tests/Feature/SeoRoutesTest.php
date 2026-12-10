<?php

namespace Tests\Feature;

use App\Models\SchoolHoliday;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_contains_seo_tags(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('<title>', false);
        $response->assertSee('Sind heute Ferien?', false);
        $response->assertSee('Welches Bundesland hat heute Ferien?', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('FAQPage', false);
    }

    public function test_state_page_contains_state_specific_seo(): void
    {
        $response = $this->get('/nordrhein-westfalen');

        $response->assertStatus(200);
        $response->assertSee('Ferien Nordrhein-Westfalen (NRW)', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('nordrhein-westfalen', false);
        $response->assertSee('FAQPage', false);
        $response->assertSee('BreadcrumbList', false);
    }

    public function test_holiday_detail_page_loads_with_exact_keyword_targeting(): void
    {
        // A later holiday in the same state, shown as "Nächste Schulferien" on the detail page.
        SchoolHoliday::create([
            'uuid'           => 'test-weihnachtsferien-nrw-2026',
            'name'           => 'Weihnachtsferien',
            'start_date'     => '2026-12-23',
            'end_date'       => '2027-01-06',
            'regional_scope' => 'subdivision',
            'temporal_scope' => '2026',
            'nationwide'     => false,
            'subdivisions'   => [['code' => 'DE-NW', 'shortName' => 'NW']],
        ]);

        SchoolHoliday::firstOrCreate(
            ['uuid' => 'test-herbstferien-nrw-2026'],
            [
                'name'           => 'Herbstferien',
                'start_date'     => '2026-10-17',
                'end_date'       => '2026-10-31',
                'regional_scope' => 'subdivision',
                'temporal_scope' => '2026',
                'nationwide'     => false,
                'subdivisions'   => [['code' => 'DE-NW', 'shortName' => 'NW']],
            ]
        );

        $response = $this->get('/nordrhein-westfalen/herbstferien-2026');

        $response->assertStatus(200);
        $response->assertSee('Herbstferien NRW 2026 (Nordrhein-Westfalen)', false);
        $response->assertSee('Herbstferien NRW 2026: Beginn am 17.10.2026.', false);
        $response->assertSee('17.10.2026', false);
        $response->assertSee('31.10.2026', false);
        $response->assertSee('Nächste Schulferien', false);
        $response->assertSee('BreadcrumbList', false);
        $response->assertSee('FAQPage', false);
    }

    public function test_sitemap_index_and_year_sections(): void
    {
        // The year sitemaps are generated from the holidays stored in the database.
        SchoolHoliday::create([
            'uuid'           => 'test-sitemap-nrw-2026',
            'name'           => 'Herbstferien',
            'start_date'     => '2026-10-17',
            'end_date'       => '2026-10-31',
            'regional_scope' => 'subdivision',
            'temporal_scope' => '2026',
            'nationwide'     => false,
            'subdivisions'   => [['code' => 'DE-NW', 'shortName' => 'NW']],
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $response->assertSee('<sitemapindex', false);
        $response->assertSee('/sitemap-main.xml', false);
        $response->assertSee('/sitemap-2026.xml', false);

        $mainResponse = $this->get('/sitemap-main.xml');
        $mainResponse->assertStatus(200);
        $mainResponse->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $mainResponse->assertSee('<urlset', false);
        $mainResponse->assertSee('/nordrhein-westfalen', false);
        $mainResponse->assertSee('/bayern', false);

        $yearResponse = $this->get('/sitemap-2026.xml');
        $yearResponse->assertStatus(200);
        $yearResponse->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $yearResponse->assertSee('<urlset', false);
    }

    public function test_holidays_spanning_new_year_are_listed_only_in_start_year_sitemap(): void
    {
        SchoolHoliday::create([
            'uuid'           => 'test-sitemap-nrw-xmas-2026',
            'name'           => 'Weihnachtsferien',
            'start_date'     => '2026-12-23',
            'end_date'       => '2027-01-06',
            'regional_scope' => 'subdivision',
            'temporal_scope' => '2026',
            'nationwide'     => false,
            'subdivisions'   => [['code' => 'DE-NW', 'shortName' => 'NW']],
        ]);

        SchoolHoliday::create([
            'uuid'           => 'test-sitemap-nrw-easter-2027',
            'name'           => 'Osterferien',
            'start_date'     => '2027-03-22',
            'end_date'       => '2027-04-03',
            'regional_scope' => 'subdivision',
            'temporal_scope' => '2027',
            'nationwide'     => false,
            'subdivisions'   => [['code' => 'DE-NW', 'shortName' => 'NW']],
        ]);

        $this->get('/sitemap-2026.xml')->assertSee('/nordrhein-westfalen/weihnachtsferien-2026', false);
        $this->get('/sitemap-2027.xml')
            ->assertStatus(200)
            ->assertSee('/nordrhein-westfalen/osterferien-2027', false)
            ->assertDontSee('/nordrhein-westfalen/weihnachtsferien-2026', false);
    }

    public function test_split_holidays_with_same_name_are_listed_once_in_sitemap(): void
    {
        foreach ([['2026-10-05', '2026-10-10'], ['2026-11-02', '2026-11-03']] as $i => [$start, $end]) {
            SchoolHoliday::create([
                'uuid'           => "test-split-mv-{$i}",
                'name'           => 'Herbstferien',
                'start_date'     => $start,
                'end_date'       => $end,
                'regional_scope' => 'subdivision',
                'temporal_scope' => '2026',
                'nationwide'     => false,
                'subdivisions'   => [['code' => 'DE-MV', 'shortName' => 'MV']],
            ]);
        }

        $content = $this->get('/sitemap-2026.xml')->assertStatus(200)->getContent();

        $this->assertSame(1, substr_count($content, '/mecklenburg-vorpommern/herbstferien-2026<'));
    }

    public function test_whatsapp_cta_is_shown_on_home_and_subpages(): void
    {
        $this->createChristmasHolidays2026();

        $this->get('/')->assertSee('whatsapp.com/channel/', false)->assertSee('Kanal folgen', false);
        $this->get('/weihnachtsferien-2026')->assertSee('Kanal folgen', false);
        $this->get('/impressum')->assertDontSee('Kanal folgen', false);
    }

    public function test_whatsapp_weekly_digest_groups_starts_and_ends(): void
    {
        $this->createChristmasHolidays2026();

        $this->artisan('app:whatsapp-weekly', ['--date' => '2026-12-20'])
            ->expectsOutputToContain('📅 *Ferien-Woche 21.12.–27.12.2026*')
            ->expectsOutputToContain('*Weihnachtsferien ab Mi 23.12.*')
            ->expectsOutputToContain('• Nordrhein-Westfalen (bis 06.01.)')
            ->expectsOutputToContain('*Weihnachtsferien ab Do 24.12.*')
            ->expectsOutputToContain('• Bayern (bis 08.01.)')
            ->expectsOutputToContain('🎅 Noch 4 Tage bis Heiligabend')
            ->assertSuccessful();

        $this->artisan('app:whatsapp-weekly', ['--date' => '2027-01-03'])
            ->expectsOutputToContain('*Weihnachtsferien bis Mi 06.01.*')
            ->expectsOutputToContain('• Nordrhein-Westfalen')
            ->expectsOutputToContain('*Weihnachtsferien bis Fr 08.01.*')
            ->expectsOutputToContain('• Bayern')
            ->assertSuccessful();

        // A week without any holidays collapses into one line.
        $this->artisan('app:whatsapp-weekly', ['--date' => '2026-11-29'])
            ->expectsOutputToContain('🏫 Diese Woche ist überall Schule')
            ->expectsOutputToContain('*Weihnachtsferien ab Mi 23.12.*')
            ->doesntExpectOutputToContain('🟢 *Ferienbeginn*')
            ->assertSuccessful();
    }

    public function test_whatsapp_weekly_post_is_sent_to_discord_as_code_block(): void
    {
        $this->createChristmasHolidays2026();
        config(['services.whatsapp.discord_webhook_url' => 'https://discord.test/api/webhooks/1/abc']);
        \Illuminate\Support\Facades\Http::fake(['discord.test/*' => \Illuminate\Support\Facades\Http::response(null, 204)]);

        $this->artisan('app:whatsapp-weekly', ['--date' => '2026-12-20', '--discord' => true])->assertSuccessful();

        \Illuminate\Support\Facades\Http::assertSentCount(2);
        \Illuminate\Support\Facades\Http::assertSent(fn($request) => str_starts_with($request['content'], "```\n📅 *Ferien-Woche 21.12.–27.12.2026*")
            && str_ends_with($request['content'], "\n```"));
    }

    public function test_whatsapp_weekly_discord_fails_without_webhook(): void
    {
        config(['services.whatsapp.discord_webhook_url' => null]);

        $this->artisan('app:whatsapp-weekly', ['--discord' => true])->assertFailed();
    }

    private function fakeOpenHolidaysApi(): void
    {
        $sh = [['code' => 'DE-SH', 'shortName' => 'SH']];
        $mv = [['code' => 'DE-MV', 'shortName' => 'MV']];
        $base = ['type' => 'School', 'regionalScope' => 'Regional', 'temporalScope' => 'FullDay', 'nationwide' => false];

        \Illuminate\Support\Facades\Http::fake([
            'openholidaysapi.org/*' => \Illuminate\Support\Facades\Http::response([
                $base + ['id' => 'sh-main', 'startDate' => '2026-10-12', 'endDate' => '2026-10-24', 'name' => [['language' => 'DE', 'text' => 'Herbstferien']], 'subdivisions' => $sh],
                $base + ['id' => 'sh-islands', 'startDate' => '2026-10-05', 'endDate' => '2026-10-24', 'name' => [['language' => 'DE', 'text' => 'Herbstferien']], 'subdivisions' => $sh,
                    'comment' => [['language' => 'DE', 'text' => 'Inseln Sylt, Föhr, Amrum, Helgoland und die Halligen']]],
                $base + ['id' => 'mv-abs', 'startDate' => '2026-10-15', 'endDate' => '2026-10-24', 'name' => [['language' => 'DE', 'text' => 'Herbstferien']], 'subdivisions' => $mv,
                    'groups' => [['code' => 'DE-MV-ABS', 'shortName' => 'MV-ABS']]],
                $base + ['id' => 'mv-bbs', 'startDate' => '2026-10-19', 'endDate' => '2026-10-24', 'name' => [['language' => 'DE', 'text' => 'Herbstferien']], 'subdivisions' => $mv,
                    'groups' => [['code' => 'DE-MV-BBS', 'shortName' => 'MV-BBS']]],
            ]),
        ]);
    }

    public function test_import_marks_regional_and_school_type_variants(): void
    {
        $this->fakeOpenHolidaysApi();

        $this->artisan('app:import-school-holidays', ['--year' => 2026])->assertSuccessful();

        $this->assertSame(2, SchoolHoliday::count()); // statewide only
        $this->assertSame('Inseln Sylt, Föhr, Amrum, Helgoland und die Halligen', SchoolHoliday::exceptions()->where('uuid', 'sh-islands')->value('exception_note'));
        $this->assertSame('Berufliche Schulen', SchoolHoliday::exceptions()->where('uuid', 'mv-bbs')->value('exception_note'));
        $this->assertNull(SchoolHoliday::where('uuid', 'mv-abs')->value('exception_note'));
    }

    public function test_reimport_adds_note_to_existing_records(): void
    {
        SchoolHoliday::create([
            'uuid' => 'sh-islands', 'name' => 'Herbstferien', 'start_date' => '2026-10-05', 'end_date' => '2026-10-24',
            'regional_scope' => 'Regional', 'temporal_scope' => 'FullDay', 'nationwide' => false,
            'subdivisions' => [['code' => 'DE-SH', 'shortName' => 'SH']],
        ]);
        $this->fakeOpenHolidaysApi();

        $this->artisan('app:import-school-holidays', ['--year' => 2026])->assertSuccessful();

        $this->assertNull(SchoolHoliday::where('uuid', 'sh-islands')->first());
        $this->assertNotNull(SchoolHoliday::exceptions()->where('uuid', 'sh-islands')->first());
    }

    public function test_variants_do_not_count_as_statewide_holidays(): void
    {
        $this->fakeOpenHolidaysApi();
        $this->artisan('app:import-school-holidays', ['--year' => 2026])->assertSuccessful();

        // 07.10.: only the SH islands are on holiday, not the state.
        $this->get('/?now=2026-10-07')
            ->assertStatus(200)
            ->assertSee('in keinem deutschen Bundesland Schulferien', false)
            ->assertSee('Die nächsten Ferien starten in Schleswig-Holstein (Herbstferien) am 12.10.2026', false);

        $this->get('/schleswig-holstein/herbstferien-2026')
            ->assertStatus(200)
            ->assertSee('12.10.2026 bis 24.10.2026', false)
            ->assertSee('Abweichende Termine', false)
            ->assertSee('Inseln Sylt, Föhr, Amrum, Helgoland und die Halligen:</strong> 05.10.2026 bis 24.10.2026', false);

        $this->get('/mecklenburg-vorpommern/herbstferien-2026')
            ->assertStatus(200)
            ->assertSee('15.10.2026 bis 24.10.2026', false)
            ->assertSee('Berufliche Schulen:</strong> 19.10.2026 bis 24.10.2026', false);
    }

    private function createChristmasHolidays2026(): void
    {
        SchoolHoliday::create([
            'uuid'           => 'test-xmas-by-2026',
            'name'           => 'Weihnachtsferien',
            'start_date'     => '2026-12-24',
            'end_date'       => '2027-01-08',
            'regional_scope' => 'subdivision',
            'temporal_scope' => '2026',
            'nationwide'     => false,
            'subdivisions'   => [['code' => 'DE-BY', 'shortName' => 'BY']],
        ]);

        SchoolHoliday::create([
            'uuid'           => 'test-xmas-nw-2026',
            'name'           => 'Weihnachtsferien',
            'start_date'     => '2026-12-23',
            'end_date'       => '2027-01-06',
            'regional_scope' => 'subdivision',
            'temporal_scope' => '2026',
            'nationwide'     => false,
            'subdivisions'   => [['code' => 'DE-NW', 'shortName' => 'NW']],
        ]);
    }

    public function test_holiday_overview_lists_all_states_sorted_by_start(): void
    {
        $this->createChristmasHolidays2026();

        $response = $this->get('/weihnachtsferien-2026?now=2026-11-28');

        $response->assertStatus(200);
        $response->assertSee('<title>', false);
        $response->assertSee('Weihnachtsferien 2026: Termine aller Bundesländer im Überblick', false);
        $response->assertSee('Erster Ferienbeginn am 23.12.2026 in Nordrhein-Westfalen.', false);
        $response->assertSeeInOrder(['23.12.2026 – 06.01.2027', '24.12.2026 – 08.01.2027']);
        $response->assertSee('/nordrhein-westfalen/weihnachtsferien-2026', false);
        $response->assertSee('/weihnachten-countdown', false);
        $response->assertSee('FAQPage', false);
        $response->assertSee('data-countdown-target', false);
    }

    public function test_holiday_overview_returns_404_without_data_or_for_unknown_type(): void
    {
        $this->createChristmasHolidays2026();

        $this->get('/weihnachtsferien-2031')->assertStatus(404);
        $this->get('/fantasieferien-2026')->assertStatus(404);
    }

    public function test_detail_page_links_to_overview(): void
    {
        $this->createChristmasHolidays2026();

        $this->get('/nordrhein-westfalen/weihnachtsferien-2026')
            ->assertStatus(200)
            ->assertSee('Alle Weihnachtsferien 2026 in Deutschland im Überblick', false);
    }

    public function test_christmas_countdown_page(): void
    {
        $this->createChristmasHolidays2026();

        $response = $this->get('/weihnachten-countdown?now=2026-11-28T12:00:00%2B01:00');

        $response->assertStatus(200);
        $response->assertSee('Weihnachts-Countdown 2026: Wie lange noch bis Weihnachten?', false);
        $response->assertSee('Heiligabend am 24.12.2026 (Donnerstag)', false);
        $response->assertSee('29.11.2026', false); // 1. Advent
        $response->assertSee('20.12.2026', false); // 4. Advent
        $response->assertSee('aria-label="Lächelnder Weihnachtsmann"', false);
        $response->assertSee('2026-12-24T00:00:00+01:00', false);
        $response->assertSee('/weihnachtsferien-2026', false);
    }

    public function test_christmas_countdown_switches_to_next_year_after_christmas(): void
    {
        $this->get('/weihnachten-countdown?now=2026-12-28T12:00:00%2B01:00')
            ->assertStatus(200)
            ->assertSee('Weihnachts-Countdown 2027', false)
            ->assertSee('2027-12-24T00:00:00+01:00', false);

        $this->get('/weihnachten-countdown?now=2026-12-24T18:00:00%2B01:00')
            ->assertStatus(200)
            ->assertSee('Frohe Weihnachten!', false);
    }

    public function test_silvester_countdown_page(): void
    {
        $this->createChristmasHolidays2026();

        $response = $this->get('/silvester-countdown?now=2026-12-31T23:00:00%2B01:00');

        $response->assertStatus(200);
        $response->assertSee('Silvester-Countdown 2026/2027: Live-Uhr bis Mitternacht', false);
        $response->assertSee('2027-01-01T00:00:00+01:00', false);
        $response->assertSee('Donnerstag', false);
        $response->assertSeeInOrder(['06.01.2027', '08.01.2027']);
        $response->assertSee('Vollbild', false);
    }

    public function test_home_shows_season_teaser_and_sitemap_lists_new_pages(): void
    {
        $this->createChristmasHolidays2026();

        $this->get('/?now=2026-11-28')
            ->assertStatus(200)
            ->assertSee('/weihnachten-countdown', false)
            ->assertSee('/silvester-countdown', false)
            ->assertSee('/weihnachtsferien-2026', false);

        $this->get('/sitemap-main.xml')
            ->assertStatus(200)
            ->assertSee('/weihnachten-countdown', false)
            ->assertSee('/silvester-countdown', false)
            ->assertSee('/weihnachtsferien-2026', false);
    }

    public function test_pages_are_edge_cacheable_until_midnight(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-28 23:50:00', 'Europe/Berlin'));

        $cacheControl = $this->get('/')->assertStatus(200)->headers->get('Cache-Control');

        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('s-maxage=600', $cacheControl); // 10 minutes until midnight
        $this->assertStringContainsString('max-age=300', $cacheControl);

        $this->travelTo(\Carbon\Carbon::parse('2026-11-28 10:00:00', 'Europe/Berlin'));
        $this->assertStringContainsString('s-maxage=50400', $this->get('/')->headers->get('Cache-Control')); // 14 hours until midnight
    }

    public function test_countdown_pages_use_short_edge_ttl(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-31 23:59:00', 'Europe/Berlin'));

        $cacheControl = $this->get('/silvester-countdown')->assertStatus(200)->headers->get('Cache-Control');

        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('s-maxage=60', $cacheControl);
    }

    public function test_now_override_and_errors_are_not_cached(): void
    {
        $this->assertStringNotContainsString('public', $this->get('/?now=2026-11-28')->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $this->get('/gibt-es-nicht')->assertStatus(404)->headers->get('Cache-Control'));
    }

    public function test_robots_txt_returns_text_with_sitemap_link(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->assertSee('User-agent: *', false);
        $response->assertSee('Sitemap:', false);
    }

    public function test_impressum_loads_with_legal_information(): void
    {
        $response = $this->get('/impressum');

        $response->assertStatus(200);
        $response->assertSee('Impressum', false);
        $response->assertSee('Angaben gemäß § 5 DDG', false);
        $response->assertSee('Tiziano Santo Metzler', false);
    }

    public function test_datenschutz_loads_with_adsense_and_gdpr_clauses(): void
    {
        $response = $this->get('/datenschutz');

        $response->assertStatus(200);
        $response->assertSee('Datenschutzerklärung', false);
        $response->assertSee('Google AdSense', false);
        $response->assertSee('adssettings.google.com', false);
        $response->assertSee('Cloudflare', false);
    }

    public function test_adsense_script_renders_when_client_id_configured(): void
    {
        config(['services.adsense.client_id' => 'ca-pub-1234567890']);

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1234567890', false);
    }

    public function test_navigation_bar_renders_across_all_pages(): void
    {
        $responseHome = $this->get('/');
        $responseHome->assertStatus(200);
        $responseHome->assertSee('SindHeuteFerien', false);
        $responseHome->assertSee('favicon.svg', false);
        $responseHome->assertSee('title="Ferien in Bayern"', false);

        $responseState = $this->get('/bayern');
        $responseState->assertStatus(200);
        $responseState->assertSee('SindHeuteFerien', false);
        $responseState->assertSee('class="active"', false);
        $responseState->assertSee('Übersicht', false);

        $responseLegal = $this->get('/impressum');
        $responseLegal->assertStatus(200);
        $responseLegal->assertSee('SindHeuteFerien', false);
        $responseLegal->assertSee('favicon.svg', false);
    }

    public function test_pwa_manifest_and_service_worker_configured(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('rel="manifest"', false);
        $response->assertSee('/manifest.webmanifest', false);
        $response->assertSee('/sw.js', false);
        $response->assertSee('name="theme-color"', false);

        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icon-192.png'));
        $this->assertFileExists(public_path('icon-512.png'));
    }
}
