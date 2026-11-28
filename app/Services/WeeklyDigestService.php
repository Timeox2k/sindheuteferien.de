<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the weekly WhatsApp channel post: which holidays start, end or are running
 * in the coming week (Monday–Sunday) across all states.
 *
 * Format: grouped by holiday + date as a bold heading, one state per line with the
 * relevant other date in brackets; empty sections are left out.
 */
class WeeklyDigestService
{
    private const WEEKDAYS = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];

    public function __construct(private HolidayService $holidayService)
    {
    }

    public function build(Carbon $today): string
    {
        $today = $today->copy()->setTimezone('Europe/Berlin')->startOfDay();
        // Posted on Sunday for the week ahead; on a Monday it covers the current week.
        $weekStart = $today->isMonday() ? $today->copy() : $today->copy()->next(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $entries = $this->collectEntries($weekStart, $weekEnd);

        $starts = $entries->filter(fn($e) => $e['start']->between($weekStart, $weekEnd));
        $ends = $entries->filter(fn($e) => $e['end']->between($weekStart, $weekEnd) && !$e['start']->between($weekStart, $weekEnd));
        $running = $entries->filter(fn($e) => $e['start']->lt($weekStart) && $e['end']->gt($weekEnd));

        $lines = ["📅 *Ferien-Woche {$weekStart->format('d.m.')}–{$weekEnd->format('d.m.Y')}*"];

        if ($entries->isEmpty()) {
            $lines[] = '';
            $lines[] = '🏫 Diese Woche ist überall Schule – kein Bundesland hat Ferien.';
        }

        if ($starts->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '🟢 *Ferienbeginn*';
            array_push($lines, ...$this->groupByDate($starts, 'start', 'ab', fn($e) => $this->until($e)));
        }

        if ($ends->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '🔴 *Letzter Ferientag*';
            array_push($lines, ...$this->groupByDate($ends, 'end', 'bis', null));
        }

        if ($running->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '🏖️ *Die ganze Woche Ferien*';
            foreach ($running->sortBy(fn($e) => $e['end']->format('Y-m-d') . $e['state']) as $e) {
                $lines[] = "• {$e['state']} – {$e['name']} bis {$this->date($e['end'])}";
            }
        }

        $next = $this->nextStartGroup($weekEnd);
        if ($next->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '⏳ *Als Nächstes*';
            array_push($lines, ...$this->groupByDate($next, 'start', 'ab', fn($e) => $this->until($e)));
        }

        $seasonal = $this->seasonalLine($today);
        if ($seasonal) {
            $lines[] = '';
            $lines[] = $seasonal;
        }

        $lines[] = '';
        $lines[] = '👉 ' . $this->siteUrl();

        return implode("\n", $lines);
    }

    /**
     * Every holiday (across all states) that touches the given period.
     */
    private function collectEntries(Carbon $from, Carbon $to): Collection
    {
        $entries = collect();

        foreach ($this->holidayService->getAllStates() as $state) {
            $holidays = collect(array_unique([$from->year, $to->year]))
                ->flatMap(fn($year) => $this->holidayService->getHolidaysForBundesland($state['kuerzel'], $year))
                ->unique('id');

            foreach ($holidays as $holiday) {
                $start = Carbon::parse($holiday['start_date_iso'], 'Europe/Berlin');
                $end = Carbon::parse($holiday['end_date_iso'], 'Europe/Berlin');

                if ($end->lt($from) || $start->gt($to)) {
                    continue;
                }

                $entries->push(['name' => $holiday['name'], 'state' => $state['name'], 'start' => $start, 'end' => $end]);
            }
        }

        return $entries;
    }

    /**
     * "*Herbstferien ab Mo 12.10.*" followed by one "• State (detail)" line per state.
     */
    private function groupByDate(Collection $entries, string $dateKey, string $prefix, ?callable $detail): array
    {
        $lines = [];

        $groups = $entries
            ->groupBy(fn($e) => $e[$dateKey]->format('Y-m-d') . '|' . $e['name'])
            ->sortKeys();

        foreach ($groups as $group) {
            if ($lines !== []) {
                $lines[] = '';
            }

            $first = $group->first();
            $lines[] = "*{$first['name']} {$prefix} {$this->day($first[$dateKey])}*";

            foreach ($group->unique('state')->sortBy('state') as $e) {
                $lines[] = '• ' . $e['state'] . ($detail ? ' (' . $detail($e) . ')' : '');
            }
        }

        return $lines;
    }

    /**
     * All states whose next holiday starts on the earliest start date after the given day.
     */
    private function nextStartGroup(Carbon $after): Collection
    {
        $candidates = collect();

        foreach ($this->holidayService->getAllStates() as $state) {
            foreach ([$after->year, $after->year + 1] as $year) {
                foreach ($this->holidayService->getHolidaysForBundesland($state['kuerzel'], $year) as $holiday) {
                    $start = Carbon::parse($holiday['start_date_iso'], 'Europe/Berlin');
                    if ($start->gt($after)) {
                        $candidates->push([
                            'name'  => $holiday['name'],
                            'state' => $state['name'],
                            'start' => $start,
                            'end'   => Carbon::parse($holiday['end_date_iso'], 'Europe/Berlin'),
                        ]);
                    }
                }
            }
        }

        if ($candidates->isEmpty()) {
            return $candidates;
        }

        $earliest = $candidates->min(fn($c) => $c['start']->format('Y-m-d'));

        return $candidates->filter(fn($c) => $c['start']->format('Y-m-d') === $earliest)->values();
    }

    private function seasonalLine(Carbon $today): ?string
    {
        $christmasEve = Carbon::create($today->year, 12, 24, 0, 0, 0, 'Europe/Berlin');

        // From mid-November until Christmas: days until Heiligabend; afterwards until New Year: Silvester clock.
        if ($today->gte(Carbon::create($today->year, 11, 15, 0, 0, 0, 'Europe/Berlin')) && $today->lt($christmasEve)) {
            $days = (int)$today->diffInDays($christmasEve);

            return "🎅 Noch {$days} " . ($days === 1 ? 'Tag' : 'Tage') . ' bis Heiligabend: ' . $this->siteUrl(route('countdown.weihnachten', [], false));
        }

        if ($today->gte($christmasEve)) {
            return '🎆 Silvester-Countdown: ' . $this->siteUrl(route('countdown.silvester', [], false));
        }

        return null;
    }

    private function until(array $entry): string
    {
        return $entry['start']->isSameDay($entry['end']) ? 'nur 1 Tag' : "bis {$this->date($entry['end'])}";
    }

    private function day(Carbon $date): string
    {
        return self::WEEKDAYS[$date->dayOfWeek] . ' ' . $this->date($date);
    }

    private function date(Carbon $date): string
    {
        return $date->format('d.m.');
    }

    private function siteUrl(string $path = '/'): string
    {
        return 'sindheuteferien.de' . ($path === '/' ? '' : $path);
    }
}
