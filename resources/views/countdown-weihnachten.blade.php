<x-layout.primary>
    <x-slot:header>
        <h1>Weihnachts-Countdown {{ $year }}</h1>
        <p>Wie lange noch bis Weihnachten? Live-Countdown bis Heiligabend am {{ $weekday }}, 24.12.{{ $year }}.</p>
    </x-slot:header>

    <main>
        <nav class="breadcrumbs" aria-label="Pfadnavigation">
            <a href="{{ route('home') }}">Startseite</a>
            <span class="separator">›</span>
            <span class="current">Weihnachts-Countdown</span>
        </nav>

        <section class="xmas-hero xmas-countdown-hero" id="countdown">
            <x-parts.snow :flakes="40"/>
            <x-parts.santa :size="170"/>
            <div class="xmas-hero-body">
                @if($isChristmas)
                    <h2>Frohe Weihnachten! 🎄</h2>
                    <p>Der Weihnachtsmann ist unterwegs – wir wünschen dir und deiner Familie schöne Feiertage.</p>
                @else
                    <h2>Noch so lange bis Heiligabend</h2>
                    <p>Der Weihnachtsmann packt schon die Geschenke ein …</p>
                    <x-parts.countdown :target="$target" :now="$now" label="Countdown bis Heiligabend {{ $year }}"/>
                    <p class="xmas-done-message" hidden style="margin: 1rem 0 0; font-weight: 700; font-size: 1.2rem;">Frohe Weihnachten! 🎄</p>
                @endif
            </div>
        </section>

        <section class="panel" id="advent">
            <h2 class="panel-header">Adventssonntage {{ $year }}</h2>
            <table class="facts-table">
                <tbody>
                    @foreach($advents as $advent)
                        <tr @if($nextAdvent && $nextAdvent['number'] === $advent['number']) style="background-color: #fef2f2; font-weight: 600;" @endif>
                            <th>{{ $advent['number'] }}. Advent</th>
                            <td>
                                Sonntag, {{ $advent['date']->format('d.m.Y') }}
                                @if($nextAdvent && $nextAdvent['number'] === $advent['number'])
                                    <span class="status-pill upcoming" style="margin-left: 0.5rem;">{{ $advent['date']->isSameDay($now) ? 'Heute' : 'Als Nächstes' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <th>Heiligabend</th>
                        <td>{{ $weekday }}, 24.12.{{ $year }}</td>
                    </tr>
                    <tr>
                        <th>1. &amp; 2. Weihnachtsfeiertag</th>
                        <td>25.12. und 26.12.{{ $year }} (bundesweite Feiertage)</td>
                    </tr>
                </tbody>
            </table>
        </section>

        @if($ferien)
            <section class="panel" id="weihnachtsferien">
                <h2 class="panel-header">Weihnachtsferien {{ $year }}: Wann ist schulfrei?</h2>
                <p style="margin-top: 0; color: #334155;">
                    Die ersten Weihnachtsferien starten am <strong>{{ $ferien['first']['holiday']['start_date'] }}</strong>
                    in {{ $ferien['first']['state']['name'] }}.
                </p>
                <div class="table-container">
                    <table class="holiday-table">
                        <thead>
                            <tr>
                                <th>Bundesland</th>
                                <th>Weihnachtsferien</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ferien['rows'] as $row)
                                <tr>
                                    <td data-label="Bundesland">{{ $row['state']['name'] }}</td>
                                    <td data-label="Weihnachtsferien">{{ $row['holiday']['start_date'] }} – {{ $row['holiday']['end_date'] }}</td>
                                    <td data-label="Details">
                                        <a href="{{ route('holiday.detail', ['bundesland' => $row['state']['slug'], 'ferien' => $row['holiday']['slug']]) }}">Termine {{ $row['state']['short'] }} →</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <a href="{{ route('holiday.overview', ['typ' => 'weihnachtsferien', 'jahr' => $year]) }}" class="action-link">
                    Alle Weihnachtsferien {{ $year }} im Vergleich →
                </a>
            </section>
        @endif

        <section class="panel" id="silvester">
            <h2 class="panel-header">Und danach: Silvester</h2>
            <p style="margin: 0;">
                Nach Weihnachten ist vor Silvester – zähle mit unserer
                <a href="{{ route('countdown.silvester') }}">Silvester-Uhr</a> die Sekunden bis Mitternacht, mit Vollbild-Modus für die Party.
            </p>
        </section>

        <section class="panel" id="faq">
            <h2 class="panel-header">Häufige Fragen rund um Weihnachten {{ $year }}</h2>
            <div class="faq-list">
                <div class="faq-card">
                    <details open>
                        <summary>Auf welchen Wochentag fällt Heiligabend {{ $year }}?</summary>
                        <div class="faq-content"><p>Heiligabend {{ $year }} fällt auf einen <strong>{{ $weekday }}</strong>, den 24.12.{{ $year }}.</p></div>
                    </details>
                </div>
                <div class="faq-card">
                    <details>
                        <summary>Wann sind die Adventssonntage {{ $year }}?</summary>
                        <div class="faq-content">
                            <p>
                                @foreach($advents as $advent)
                                    {{ $advent['number'] }}. Advent: <strong>{{ $advent['date']->format('d.m.Y') }}</strong>@if(!$loop->last), @endif
                                @endforeach
                            </p>
                        </div>
                    </details>
                </div>
                <div class="faq-card">
                    <details>
                        <summary>Zählt der Countdown bis zum 24. oder 25. Dezember?</summary>
                        <div class="faq-content"><p>Der Countdown läuft bis Heiligabend, <strong>24.12.{{ $year }} um 0:00 Uhr</strong> (deutsche Zeit) – dem Tag der Bescherung.</p></div>
                    </details>
                </div>
            </div>
        </section>
    </main>

    <x-parts.countdown-script/>
    <script>
        document.addEventListener('countdown:done', function () {
            var msg = document.querySelector('.xmas-done-message');
            if (msg) msg.hidden = false;
        });
    </script>
</x-layout.primary>
