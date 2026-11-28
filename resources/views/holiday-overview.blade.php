@php
    $berlinNow = app(\App\Services\HolidayService::class)->getNow()->setTimezone('Europe/Berlin');
@endphp

<x-layout.primary>
    <x-slot:header>
        <h1>{{ $name }} {{ $year }} in Deutschland</h1>
        <p>Alle Termine der {{ $name }} {{ $year }} für {{ count($overview['rows']) }} Bundesländer – sortiert nach Ferienbeginn, mit Dauer und Kalenderwochen.</p>
    </x-slot:header>

    <main>
        <nav class="breadcrumbs" aria-label="Pfadnavigation">
            <a href="{{ route('home') }}">Startseite</a>
            <span class="separator">›</span>
            <span class="current">{{ $name }} {{ $year }}</span>
        </nav>

        @if($type === 'weihnachtsferien')
            <section class="xmas-hero" aria-label="Weihnachts-Countdown">
                <x-parts.snow/>
                <x-parts.santa :size="120"/>
                <div class="xmas-hero-body">
                    <h2>Ho ho ho – bald ist Weihnachten!</h2>
                    <p>Wie lange dauert es noch bis Heiligabend? Der Weihnachtsmann zählt live mit.</p>
                    <a href="{{ route('countdown.weihnachten') }}" class="xmas-button">Zum Weihnachts-Countdown →</a>
                </div>
            </section>
        @endif

        @if($nextStart)
            @php
                $startTarget = \Carbon\Carbon::parse($nextStart['holiday']['start_date_iso'], 'Europe/Berlin')->startOfDay();
            @endphp
            <section class="panel" id="countdown">
                <h2 class="panel-header">Countdown: Nächster Beginn der {{ $name }} {{ $year }}</h2>
                <p style="margin-top: 0; color: #334155;">
                    Als Nächstes starten die {{ $name }} in <strong>{{ $nextStart['state']['name'] }}</strong>
                    am <strong>{{ $nextStart['holiday']['start_date'] }}</strong>.
                </p>
                <x-parts.countdown class="light" :target="$startTarget" :now="$berlinNow" label="Countdown bis zum nächsten Ferienbeginn"/>
            </section>
        @endif

        <section class="panel" id="termine">
            <h2 class="panel-header">{{ $name }} {{ $year }}: Termine aller Bundesländer</h2>

            <div class="table-container">
                <table class="holiday-table">
                    <thead>
                        <tr>
                            <th>Bundesland</th>
                            <th>Zeitraum</th>
                            <th>Dauer</th>
                            <th>Kalenderwoche</th>
                            <th>Status</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($overview['rows'] as $row)
                            @php
                                $state = $row['state'];
                                $holiday = $row['holiday'];
                            @endphp
                            <tr>
                                <td data-label="Bundesland">
                                    <a href="{{ route('bundesland', ['bundesland' => $state['slug']]) }}">{{ $state['name'] }}</a>
                                </td>
                                <td data-label="Zeitraum">{{ $holiday['start_date'] }} – {{ $holiday['end_date'] }}</td>
                                <td data-label="Dauer">{{ $holiday['duration'] }} Tage</td>
                                <td data-label="Kalenderwoche">
                                    @if($holiday['start_kw'] === $holiday['end_kw'])
                                        KW {{ $holiday['start_kw'] }}
                                    @else
                                        KW {{ $holiday['start_kw'] }}–{{ $holiday['end_kw'] }}
                                    @endif
                                </td>
                                <td data-label="Status">
                                    @if($holiday['status'] === 'active')
                                        <span class="status-pill active">Läuft gerade</span>
                                    @elseif($holiday['status'] === 'past')
                                        <span class="status-pill past">Vorbei</span>
                                    @else
                                        <span class="status-pill upcoming">in {{ $holiday['days_diff'] }} {{ $holiday['days_diff'] === 1 ? 'Tag' : 'Tagen' }}</span>
                                    @endif
                                </td>
                                <td data-label="Details">
                                    <a href="{{ route('holiday.detail', ['bundesland' => $state['slug'], 'ferien' => $holiday['slug']]) }}">
                                        {{ $name }} {{ $state['short'] }} →
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(!empty($overview['missing']))
                <p style="margin: 1rem 0 0; font-size: 0.9rem; color: #475569;">
                    Keine {{ $name }} {{ $year }} im Ferienkalender:
                    @foreach($overview['missing'] as $state)
                        <a href="{{ route('bundesland', ['bundesland' => $state['slug']]) }}">{{ $state['name'] }}</a>@if(!$loop->last), @endif
                    @endforeach
                </p>
            @endif
        </section>

        <section class="panel" id="fakten">
            <h2 class="panel-header">Die {{ $name }} {{ $year }} auf einen Blick</h2>
            <table class="facts-table">
                <tbody>
                    <tr>
                        <th>Erster Ferienbeginn</th>
                        <td>{{ $overview['first']['holiday']['start_date'] }} in {{ $overview['first']['state']['name'] }}</td>
                    </tr>
                    <tr>
                        <th>Letzter Ferienbeginn</th>
                        <td>{{ $overview['last']['holiday']['start_date'] }} in {{ $overview['last']['state']['name'] }}</td>
                    </tr>
                    <tr>
                        <th>Längste Ferien</th>
                        <td>{{ $overview['longest']['holiday']['duration'] }} Tage in {{ $overview['longest']['state']['name'] }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        @if($otherYears->isNotEmpty() || $otherTypes->isNotEmpty())
            <section class="panel" id="weitere">
                <h2 class="panel-header">Weitere Ferien-Übersichten</h2>
                @if($otherYears->isNotEmpty())
                    <p style="margin: 0 0 0.5rem; font-size: 0.95rem;">
                        <strong>{{ $name }} in anderen Jahren:</strong>
                        @foreach($otherYears as $oy)
                            <a href="{{ route('holiday.overview', ['typ' => $type, 'jahr' => $oy]) }}">{{ $name }} {{ $oy }}</a>@if(!$loop->last) · @endif
                        @endforeach
                    </p>
                @endif
                @if($otherTypes->isNotEmpty())
                    <p style="margin: 0; font-size: 0.95rem;">
                        <strong>Weitere Ferien {{ $year }}:</strong>
                        @foreach($otherTypes as $slug => $label)
                            <a href="{{ route('holiday.overview', ['typ' => $slug, 'jahr' => $year]) }}">{{ $label }} {{ $year }}</a>@if(!$loop->last) · @endif
                        @endforeach
                    </p>
                @endif
            </section>
        @endif

        <section class="panel" id="faq">
            <h2 class="panel-header">Häufige Fragen zu den {{ $name }} {{ $year }}</h2>
            <div class="faq-list">
                <div class="faq-card">
                    <details open>
                        <summary>Wann beginnen die {{ $name }} {{ $year }}?</summary>
                        <div class="faq-content"><p>{{ $firstAnswer }}</p></div>
                    </details>
                </div>
                <div class="faq-card">
                    <details>
                        <summary>Welches Bundesland hat die längsten {{ $name }} {{ $year }}?</summary>
                        <div class="faq-content"><p>{{ $longestAnswer }}</p></div>
                    </details>
                </div>
            </div>
        </section>
    </main>

    <x-parts.countdown-script/>
</x-layout.primary>
