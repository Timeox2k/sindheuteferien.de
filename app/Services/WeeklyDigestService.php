<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the weekly WhatsApp channel post: which holidays start, end or are running
 * in the coming week (Monday–Sunday) across all states.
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
        $ends = $entries->filter(fn($e) => $e['end']->between($weekStart, $weekEnd));
        $running = $entries->filter(fn($e) => $e['start']->lt($weekStart) && $e['end']->gt($weekEnd));

        $lines = [];
        $lines[] = "📅 *Ferien-Woche {$weekStart->format('d.m.')}–{$weekEnd->format('d.m.Y')}*";
        $lines[] = '';
        $lines[] = '🟢 *Ferienbeginn:*';
        array_push($lines, ...$this->formatGroup($starts, 'start', 'ab'));
        $lines[] = '';
        $lines[] = '🔴 *Ferienende (letzter Ferientag):*';
        array_push($lines, ...$this->formatGroup($ends, 'end', 'bis'));
        $lines[] = '';
        $lines[] = '🏖️ *Die ganze Woche Ferien:*';
        array_push($lines, ...$this->formatGroup($running, null, null));

        $next = $this->nextStart($weekEnd);
        if ($next) {
            $lines[] = '';
            $lines[] = "⏳ Danach als Nächstes: {$next['name']} ab {$this->day($next['start'])} in {$next['states']}";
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
     * Every holiday (across all states) that touches the given week.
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

                $entries->push([
                    'name'  => $holiday['name'],
                    'state' => $state['name'],
                    'start' => $start,
                    'end'   => $end,
                ]);
            }
        }

        return $entries;
    }

    /**
     * Groups entries with the same holiday name and date into one line.
     */
    private function formatGroup(Collection $entries, ?string $dateKey, ?string $prefix): array
    {
        if ($entries->isEmpty()) {
            return ['–'];
        }

        return $entries
            ->groupBy(fn($e) => $e['name'] . '|' . ($dateKey ? $e[$dateKey]->format('Y-m-d') : $e['end']->format('Y-m-d')))
            ->sortBy(fn($group) => ($dateKey ? $group->first()[$dateKey] : $group->first()['end'])->format('Y-m-d') . $group->first()['name'])
            ->map(function (Collection $group) use ($dateKey, $prefix) {
                $first = $group->first();
                $states = $group->pluck('state')->unique()->sort()->implode(', ');
                $when = $dateKey
                    ? "{$prefix} {$this->day($first[$dateKey])}"
                    : "bis {$this->day($first['end'])}";

                return "• {$first['name']} {$when}: {$states}";
            })
            ->values()
            ->all();
    }

    private function nextStart(Carbon $after): ?array
    {
        $candidates = collect();

        foreach ($this->holidayService->getAllStates() as $state) {
            foreach ([$after->year, $after->year + 1] as $year) {
                foreach ($this->holidayService->getHolidaysForBundesland($state['kuerzel'], $year) as $holiday) {
                    $start = Carbon::parse($holiday['start_date_iso'], 'Europe/Berlin');
                    if ($start->gt($after)) {
                        $candidates->push(['name' => $holiday['name'], 'state' => $state['name'], 'start' => $start]);
                    }
                }
            }
        }

        if ($candidates->isEmpty()) {
            return null;
        }

        $earliest = $candidates->min(fn($c) => $c['start']->format('Y-m-d'));
        $first = $candidates->filter(fn($c) => $c['start']->format('Y-m-d') === $earliest);

        return [
            'name'   => $first->first()['name'],
            'start'  => $first->first()['start'],
            'states' => $first->pluck('state')->unique()->sort()->implode(', '),
        ];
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

    private function day(Carbon $date): string
    {
        return self::WEEKDAYS[$date->dayOfWeek] . ' ' . $date->format('d.m.');
    }

    private function siteUrl(string $path = '/'): string
    {
        return 'sindheuteferien.de' . ($path === '/' ? '' : $path);
    }
}
