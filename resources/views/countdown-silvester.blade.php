<x-layout.primary>
    <x-slot:header>
        <h1>Silvester-Countdown {{ $silvesterYear }}/{{ $newYear }}</h1>
        <p>Live-Uhr bis Mitternacht: sekundengenau bis Neujahr am 01.01.{{ $newYear }} um 0:00 Uhr.</p>
    </x-slot:header>

    <style>
        .nye-stage {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            padding: 2rem 1.5rem;
            margin-bottom: 1.75rem;
            color: #ffffff;
            text-align: center;
            background:
                radial-gradient(1.5px 1.5px at 12% 22%, #ffffff 50%, transparent 51%),
                radial-gradient(1px 1px at 28% 68%, #e0e7ff 50%, transparent 51%),
                radial-gradient(1.5px 1.5px at 47% 14%, #ffffff 50%, transparent 51%),
                radial-gradient(1px 1px at 63% 52%, #c7d2fe 50%, transparent 51%),
                radial-gradient(1.5px 1.5px at 78% 28%, #ffffff 50%, transparent 51%),
                radial-gradient(1px 1px at 90% 74%, #e0e7ff 50%, transparent 51%),
                radial-gradient(1px 1px at 6% 84%, #ffffff 50%, transparent 51%),
                linear-gradient(180deg, #020617 0%, #1e1b4b 70%, #312e81 100%);
        }

        .nye-stage > *:not(canvas) {
            position: relative;
            z-index: 1;
        }

        .nye-stage canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }

        .nye-stage h2 {
            margin: 0 0 0.25rem;
            font-size: 1.5rem;
            color: #ffffff;
        }

        .nye-stage .nye-sub {
            margin: 0 0 1.25rem;
            color: #c7d2fe;
        }

        .nye-stage .countdown {
            margin: 0 auto;
        }

        .nye-clock {
            margin: 1.25rem 0 0;
            font-size: 0.95rem;
            color: #c7d2fe;
        }

        .nye-clock strong {
            font-variant-numeric: tabular-nums;
            color: #ffffff;
            font-size: 1.1rem;
        }

        .nye-final {
            font-size: clamp(5rem, 22vw, 14rem);
            font-weight: 900;
            line-height: 1;
            margin: 0.5rem 0;
            font-variant-numeric: tabular-nums;
            text-shadow: 0 0 30px rgba(165, 180, 252, 0.8);
            animation: nye-pulse 1s ease-in-out infinite;
        }

        .nye-celebrate-wrap {
            font-size: clamp(2rem, 7vw, 4.5rem);
            font-weight: 900;
            line-height: 1.15;
            margin: 0.5rem 0 1rem;
        }

        .nye-celebrate {
            background: linear-gradient(90deg, #fde68a, #f9a8d4, #a5b4fc, #fde68a);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nye-actions {
            margin-top: 1.25rem;
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .nye-actions button {
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 6px;
            padding: 0.5rem 1rem;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        .nye-actions button:hover {
            background: rgba(255, 255, 255, 0.25);
        }

        .nye-stage:fullscreen {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            border-radius: 0;
            margin: 0;
        }

        .nye-stage:fullscreen .countdown {
            max-width: 90vw;
            width: 90vw;
        }

        .nye-stage:fullscreen .countdown-value {
            font-size: 9vw;
        }

        .nye-stage:fullscreen h2 {
            font-size: 3vw;
        }

        @keyframes nye-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); }
        }

        @media (prefers-reduced-motion: reduce) {
            .nye-final { animation: none; }
        }
    </style>

    <main>
        <nav class="breadcrumbs" aria-label="Pfadnavigation">
            <a href="{{ route('home') }}">Startseite</a>
            <span class="separator">›</span>
            <span class="current">Silvester-Countdown</span>
        </nav>

        <section class="nye-stage" id="countdown" data-new-year="{{ $newYear }}">
            <canvas aria-hidden="true"></canvas>

            <div class="nye-running" @if($isNewYearsDay) hidden @endif>
                <h2>Countdown bis Neujahr {{ $newYear }}</h2>
                <p class="nye-sub">Silvester ist am {{ $weekday }}, 31.12.{{ $silvesterYear }}</p>
                <x-parts.countdown :target="$target" :now="$now" label="Countdown bis Neujahr {{ $newYear }}"/>
                <div class="nye-final" hidden aria-live="assertive"></div>
            </div>

            <div class="nye-done" @unless($isNewYearsDay) hidden @endunless>
                <div class="nye-celebrate-wrap"><span class="nye-celebrate">Frohes neues Jahr {{ $isNewYearsDay ? $now->year : $newYear }}!</span> <span class="nye-celebrate-emoji" aria-hidden="true">🎆</span></div>
                <p class="nye-sub">Wir wünschen dir ein gesundes und glückliches neues Jahr.</p>
            </div>

            <p class="nye-clock">Aktuelle Uhrzeit (Deutschland): <strong id="nye-clock">{{ $now->format('H:i:s') }}</strong> Uhr</p>

            <div class="nye-actions">
                <button type="button" id="nye-fullscreen">⛶ Vollbild für die Party</button>
            </div>
        </section>

        <p style="margin: -0.75rem 0 1.75rem; font-size: 0.85rem; color: #64748b;">
            Hinweis: Der Countdown nutzt die Uhrzeit deines Geräts. Smartphones und PCs stellen ihre Uhr in der Regel automatisch – dann stimmt der Countdown sekundengenau.
        </p>

        @if($ferienEnds->isNotEmpty())
            <section class="panel" id="schulbeginn">
                <h2 class="panel-header">Nach Silvester: Wann enden die Weihnachtsferien?</h2>
                <p style="margin-top: 0; color: #334155;">
                    Letzter Ferientag der Weihnachtsferien {{ $ferien['year'] }}/{{ $ferien['year'] + 1 }} in allen Bundesländern, sortiert nach Ferienende:
                </p>
                <div class="table-container">
                    <table class="holiday-table">
                        <thead>
                            <tr>
                                <th>Bundesland</th>
                                <th>Letzter Ferientag</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ferienEnds as $row)
                                <tr>
                                    <td data-label="Bundesland">{{ $row['state']['name'] }}</td>
                                    <td data-label="Letzter Ferientag">{{ $row['holiday']['end_date'] }}</td>
                                    <td data-label="Details">
                                        <a href="{{ route('holiday.detail', ['bundesland' => $row['state']['slug'], 'ferien' => $row['holiday']['slug']]) }}">Termine {{ $row['state']['short'] }} →</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <a href="{{ route('holiday.overview', ['typ' => 'weihnachtsferien', 'jahr' => $ferien['year']]) }}" class="action-link">
                    Alle Weihnachtsferien {{ $ferien['year'] }} im Vergleich →
                </a>
            </section>
        @endif

        <section class="panel" id="faq">
            <h2 class="panel-header">Häufige Fragen zu Silvester {{ $silvesterYear }}</h2>
            <div class="faq-list">
                <div class="faq-card">
                    <details open>
                        <summary>Auf welchen Wochentag fällt Silvester {{ $silvesterYear }}?</summary>
                        <div class="faq-content"><p>Silvester {{ $silvesterYear }} fällt auf einen <strong>{{ $weekday }}</strong>, den 31.12.{{ $silvesterYear }}. Um 0:00 Uhr beginnt das Jahr {{ $newYear }}.</p></div>
                    </details>
                </div>
                <div class="faq-card">
                    <details>
                        <summary>Ist Silvester ein Feiertag?</summary>
                        <div class="faq-content"><p>Nein, der 31. Dezember ist kein gesetzlicher Feiertag. Neujahr (01.01.) ist dagegen in allen Bundesländern ein gesetzlicher Feiertag. Für Schüler fällt Silvester in die Weihnachtsferien.</p></div>
                    </details>
                </div>
                <div class="faq-card">
                    <details>
                        <summary>Kann ich den Countdown auf dem Fernseher oder Beamer zeigen?</summary>
                        <div class="faq-content"><p>Ja. Öffne die Seite im Browser und tippe auf <strong>„Vollbild für die Party“</strong>. Der Bildschirm bleibt dann – sofern dein Gerät das unterstützt – bis Mitternacht an.</p></div>
                    </details>
                </div>
            </div>
            <p style="margin: 1rem 0 0;">
                Noch vor Weihnachten? Hier geht’s zum <a href="{{ route('countdown.weihnachten') }}">Weihnachts-Countdown</a>.
            </p>
        </section>
    </main>

    <x-parts.countdown-script/>
    <script>
        (function () {
            var stage = document.getElementById('countdown');
            var running = stage.querySelector('.nye-running');
            var done = stage.querySelector('.nye-done');
            var finalEl = stage.querySelector('.nye-final');
            var timer = stage.querySelector('[data-countdown-target]');
            var clockEl = document.getElementById('nye-clock');
            var canvas = stage.querySelector('canvas');
            var ctx = canvas.getContext('2d');
            var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var clockFormat = new Intl.DateTimeFormat('de-DE', { timeZone: 'Europe/Berlin', hour: '2-digit', minute: '2-digit', second: '2-digit' });

            // Live clock + last-10-seconds display
            setInterval(function () {
                clockEl.textContent = clockFormat.format(new Date(window.shfNow()));
                if (!timer || timer.classList.contains('is-done')) return;
                var left = parseInt(timer.getAttribute('data-seconds-left'), 10);
                if (left > 0 && left <= 10) {
                    timer.hidden = true;
                    finalEl.hidden = false;
                    finalEl.textContent = left;
                }
            }, 200);

            // Fireworks
            var rockets = [], sparks = [], animating = false, showUntil = 0;
            var colors = ['#fde68a', '#f9a8d4', '#a5b4fc', '#86efac', '#fca5a5', '#ffffff', '#fdba74'];

            function resize() {
                canvas.width = stage.clientWidth * (window.devicePixelRatio || 1);
                canvas.height = stage.clientHeight * (window.devicePixelRatio || 1);
            }

            function launch() {
                rockets.push({
                    x: canvas.width * (0.15 + Math.random() * 0.7),
                    y: canvas.height,
                    vy: -(canvas.height / 55) * (0.8 + Math.random() * 0.3),
                    targetY: canvas.height * (0.15 + Math.random() * 0.35),
                    color: colors[Math.floor(Math.random() * colors.length)]
                });
            }

            function explode(r) {
                var count = 70, speed = canvas.width / 220;
                for (var i = 0; i < count; i++) {
                    var angle = (Math.PI * 2 * i) / count;
                    var v = speed * (0.5 + Math.random() * 0.7);
                    sparks.push({ x: r.x, y: r.y, vx: Math.cos(angle) * v, vy: Math.sin(angle) * v, life: 1, color: r.color });
                }
            }

            function frame() {
                ctx.globalCompositeOperation = 'destination-out';
                ctx.fillStyle = 'rgba(0, 0, 0, 0.25)';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.globalCompositeOperation = 'lighter';

                if (Date.now() < showUntil && Math.random() < 0.06) launch();

                var dot = Math.max(2, canvas.width / 500);
                rockets = rockets.filter(function (r) {
                    r.y += r.vy;
                    ctx.fillStyle = r.color;
                    ctx.fillRect(r.x, r.y, dot, dot * 3);
                    if (r.y <= r.targetY) { explode(r); return false; }
                    return true;
                });

                sparks = sparks.filter(function (s) {
                    s.x += s.vx;
                    s.y += s.vy;
                    s.vy += canvas.height / 9000;
                    s.vx *= 0.985;
                    s.life -= 0.012;
                    ctx.globalAlpha = Math.max(0, s.life);
                    ctx.fillStyle = s.color;
                    ctx.fillRect(s.x, s.y, dot, dot);
                    ctx.globalAlpha = 1;
                    return s.life > 0;
                });

                if (Date.now() < showUntil || rockets.length || sparks.length) {
                    requestAnimationFrame(frame);
                } else {
                    animating = false;
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                }
            }

            function fireworks(seconds) {
                if (reduceMotion) return;
                resize();
                showUntil = Math.max(showUntil, Date.now() + seconds * 1000);
                for (var i = 0; i < 3; i++) launch();
                if (!animating) { animating = true; requestAnimationFrame(frame); }
            }

            window.addEventListener('resize', function () { if (animating) resize(); });

            document.addEventListener('countdown:done', function () {
                running.hidden = true;
                done.hidden = false;
                fireworks(90);
            });

            // Page opened on New Year's Day: celebrate right away.
            if (running.hidden) fireworks(10);

            // Fullscreen + keep the screen awake for the party
            var wakeLock = null;
            function requestWakeLock() {
                if ('wakeLock' in navigator) {
                    navigator.wakeLock.request('screen').then(function (lock) { wakeLock = lock; }).catch(function () {});
                }
            }

            var fsButton = document.getElementById('nye-fullscreen');
            if (!stage.requestFullscreen && !stage.webkitRequestFullscreen) {
                fsButton.hidden = true;
            }
            fsButton.addEventListener('click', function () {
                var req = stage.requestFullscreen || stage.webkitRequestFullscreen;
                if (req) req.call(stage);
                requestWakeLock();
            });

            document.addEventListener('visibilitychange', function () {
                if (wakeLock !== null && document.visibilityState === 'visible') requestWakeLock();
            });
        })();
    </script>
</x-layout.primary>
