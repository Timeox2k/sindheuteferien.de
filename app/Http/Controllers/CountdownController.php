<?php

namespace App\Http\Controllers;

use App\Facades\Page;
use App\Services\HolidayService;
use Carbon\Carbon;

class CountdownController extends Controller
{
    private const TZ = 'Europe/Berlin';

    public function weihnachten(HolidayService $holidayService)
    {
        $now = $holidayService->getNow()->setTimezone(self::TZ);

        // The page stays on the current year through the Christmas days (24.–26.12.).
        $year = $now->gte(Carbon::create($now->year, 12, 27, 0, 0, 0, self::TZ)) ? $now->year + 1 : $now->year;
        $target = Carbon::create($year, 12, 24, 0, 0, 0, self::TZ);
        $isChristmas = $now->gte($target);
        $weekday = $target->locale('de')->translatedFormat('l');

        $fourthAdvent = $target->isSunday() ? $target->copy() : $target->copy()->previous(Carbon::SUNDAY);
        $advents = collect([3, 2, 1, 0])->map(fn($weeksBefore) => [
            'number' => 4 - $weeksBefore,
            'date'   => $fourthAdvent->copy()->subWeeks($weeksBefore),
        ]);
        $nextAdvent = $advents->first(fn($a) => $a['date']->gte($now->copy()->startOfDay()));

        $ferien = $holidayService->getHolidayOverview('weihnachtsferien', $year);

        // Only fixed dates in title/description – a relative "noch X Tage" would go stale in the snippet.
        Page::setTitle("Weihnachts-Countdown {$year}: Wie lange noch bis Weihnachten?");
        Page::setDescription("Live-Countdown bis Heiligabend am 24.12.{$year} ({$weekday}) – Tage, Stunden, Minuten & Sekunden bis Weihnachten, alle Adventssonntage und die Weihnachtsferien {$year} aller Bundesländer.");
        Page::setCanonical(route('countdown.weihnachten'));
        Page::setKeywords("weihnachten countdown, wie lange noch bis weihnachten, wie viele tage bis weihnachten, countdown heiligabend {$year}, adventssonntage {$year}");

        Page::addBreadcrumb('Startseite', route('home'));
        Page::addBreadcrumb('Weihnachts-Countdown', route('countdown.weihnachten'));

        $adventText = $advents->map(fn($a) => "{$a['number']}. Advent: {$a['date']->format('d.m.Y')}")->implode(', ');

        Page::addSchema([
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array_values(array_filter([
                [
                    '@type'          => 'Question',
                    'name'           => "Auf welchen Wochentag fällt Heiligabend {$year}?",
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => "Heiligabend {$year} fällt auf einen {$weekday}, den 24.12.{$year}."],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => "Wann sind die Adventssonntage {$year}?",
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => "Die Adventssonntage {$year}: {$adventText}."],
                ],
                $ferien ? [
                    '@type'          => 'Question',
                    'name'           => "Wann beginnen die Weihnachtsferien {$year}?",
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => "Die Weihnachtsferien {$year} beginnen zuerst in {$ferien['first']['state']['name']} am {$ferien['first']['holiday']['start_date']}."],
                ] : null,
            ])),
        ]);

        return view('countdown-weihnachten', [
            'now'         => $now,
            'year'        => $year,
            'target'      => $target,
            'isChristmas' => $isChristmas,
            'weekday'     => $weekday,
            'advents'     => $advents,
            'nextAdvent'  => $nextAdvent,
            'ferien'      => $ferien,
        ]);
    }

    public function silvester(HolidayService $holidayService)
    {
        $now = $holidayService->getNow()->setTimezone(self::TZ);

        $newYear = $now->year + 1;
        $target = Carbon::create($newYear, 1, 1, 0, 0, 0, self::TZ);
        $isNewYearsDay = $now->month === 1 && $now->day === 1;
        $silvesterYear = $newYear - 1;
        $weekday = Carbon::create($silvesterYear, 12, 31, 0, 0, 0, self::TZ)->locale('de')->translatedFormat('l');

        // Weihnachtsferien that started in December of the Silvester year end in early January.
        $ferien = $holidayService->getHolidayOverview('weihnachtsferien', $isNewYearsDay ? $now->year - 1 : $silvesterYear);
        $ferienEnds = $ferien
            ? collect($ferien['rows'])->sortBy(fn($r) => [$r['holiday']['end_date_iso'], $r['state']['name']])->values()
            : collect();

        Page::setTitle("Silvester-Countdown {$silvesterYear}/{$newYear}: Live-Uhr bis Mitternacht");
        Page::setDescription("Sekundengenauer Countdown bis Neujahr {$newYear} – Live-Uhr bis 0:00 Uhr am 01.01.{$newYear}, mit Vollbild-Modus für die Silvesterparty und Feuerwerk um Mitternacht.");
        Page::setCanonical(route('countdown.silvester'));
        Page::setKeywords("silvester countdown, countdown neujahr {$newYear}, silvester uhr, wie lange noch bis silvester, countdown {$newYear}");

        Page::addBreadcrumb('Startseite', route('home'));
        Page::addBreadcrumb('Silvester-Countdown', route('countdown.silvester'));

        Page::addSchema([
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array_values(array_filter([
                [
                    '@type'          => 'Question',
                    'name'           => "Auf welchen Wochentag fällt Silvester {$silvesterYear}?",
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => "Silvester {$silvesterYear} fällt auf einen {$weekday}, den 31.12.{$silvesterYear}. Um 0:00 Uhr beginnt das Jahr {$newYear}."],
                ],
                $ferienEnds->isNotEmpty() ? [
                    '@type'          => 'Question',
                    'name'           => "Wann enden die Weihnachtsferien nach Silvester {$silvesterYear}?",
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => "Die Weihnachtsferien enden zuerst in {$ferienEnds->first()['state']['name']} am {$ferienEnds->first()['holiday']['end_date']} und zuletzt in {$ferienEnds->last()['state']['name']} am {$ferienEnds->last()['holiday']['end_date']}."],
                ] : null,
            ])),
        ]);

        return view('countdown-silvester', [
            'now'           => $now,
            'newYear'       => $newYear,
            'silvesterYear' => $silvesterYear,
            'target'        => $target,
            'isNewYearsDay' => $isNewYearsDay,
            'weekday'       => $weekday,
            'ferien'        => $ferien,
            'ferienEnds'    => $ferienEnds,
        ]);
    }
}
