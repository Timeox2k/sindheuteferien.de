<?php

namespace App\Http\Controllers;

use App\Facades\Page;
use App\Services\HolidayService;
use Illuminate\Http\Request;

class HolidayOverviewController extends Controller
{
    public function __invoke(Request $request, HolidayService $holidayService)
    {
        $type = $request->route('typ');
        $year = (int)$request->route('jahr');

        $overview = $holidayService->getHolidayOverview($type, $year);

        if (!$overview) {
            abort(404);
        }

        $name = $overview['name'];
        $first = $overview['first'];
        $last = $overview['last'];
        $stateCount = count($overview['rows']);
        $today = $holidayService->getNow()->startOfDay();

        // Only fixed dates go into title/description, never a relative status that goes stale.
        Page::setTitle("{$name} {$year}: Termine aller Bundesländer im Überblick");
        Page::setDescription("{$name} {$year} in Deutschland: Erster Ferienbeginn am {$first['holiday']['start_date']} in {$first['state']['name']}. Alle Termine, Dauer & Countdown für {$stateCount} Bundesländer im Vergleich.");
        Page::setCanonical(route('holiday.overview', ['typ' => $type, 'jahr' => $year]));
        Page::setKeywords("{$name} {$year}, wann sind {$name} {$year}, {$name} {$year} bundesländer, {$name} {$year} deutschland, wann beginnen die {$name} {$year}");

        Page::addBreadcrumb('Startseite', route('home'));
        Page::addBreadcrumb("{$name} {$year}", route('holiday.overview', ['typ' => $type, 'jahr' => $year]));

        $firstAnswer = "Die {$name} {$year} beginnen zuerst in {$first['state']['name']} am {$first['holiday']['start_date']}. "
            . "Als letztes Bundesland startet {$last['state']['name']} am {$last['holiday']['start_date']}.";

        $longest = $overview['longest'];
        $longestAnswer = "Die längsten {$name} {$year} hat {$longest['state']['name']} mit {$longest['holiday']['duration']} Kalendertagen "
            . "({$longest['holiday']['start_date']} bis {$longest['holiday']['end_date']}).";

        Page::addSchema([
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => [
                [
                    '@type'          => 'Question',
                    'name'           => "Wann beginnen die {$name} {$year}?",
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $firstAnswer],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => "Welches Bundesland hat die längsten {$name} {$year}?",
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $longestAnswer],
                ],
            ],
        ]);

        $otherYears = collect($holidayService->getOverviewYears($type))
            ->reject(fn($y) => $y === $year)
            ->values();

        $otherTypes = collect(HolidayService::OVERVIEW_TYPES)
            ->except($type)
            ->filter(fn($label, $slug) => in_array($year, $holidayService->getOverviewYears($slug), true));

        // Countdown target: next start date that is still ahead.
        $nextStart = collect($overview['rows'])->first(fn($r) => $r['holiday']['days_diff'] > 0);

        return view('holiday-overview', [
            'overview'      => $overview,
            'type'          => $type,
            'name'          => $name,
            'year'          => $year,
            'today'         => $today,
            'firstAnswer'   => $firstAnswer,
            'longestAnswer' => $longestAnswer,
            'otherYears'    => $otherYears,
            'otherTypes'    => $otherTypes,
            'nextStart'     => $nextStart,
        ]);
    }
}
