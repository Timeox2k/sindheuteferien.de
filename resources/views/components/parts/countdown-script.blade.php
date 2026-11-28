{{--
    Live countdown for every [data-countdown-target="<ISO date with offset>"] element.
    Children with [data-unit="days|hours|minutes|seconds"] are filled in; the server
    already renders the initial values, so the page works without JavaScript.
    When a target is reached the element gets .is-done and fires "countdown:done".
--}}
<script>
    (function () {
        // ?now=... (testing) shifts the clock; otherwise the device clock is used.
        var override = document.querySelector('[data-now]');
        var offset = override ? Date.parse(override.getAttribute('data-now')) - Date.now() : 0;
        window.shfNow = function () { return Date.now() + offset; };

        var els = Array.prototype.slice.call(document.querySelectorAll('[data-countdown-target]'));
        if (!els.length) return;

        function pad(n) { return n < 10 ? '0' + n : String(n); }

        function tick() {
            var now = window.shfNow();
            els.forEach(function (el) {
                if (el.classList.contains('is-done')) return;
                var diff = Math.max(0, Date.parse(el.getAttribute('data-countdown-target')) - now);
                // Round up so the countdown matches the wall clock (23:59:55 → 5 seconds left).
                var s = Math.ceil(diff / 1000);
                var parts = {
                    days: Math.floor(s / 86400),
                    hours: Math.floor(s % 86400 / 3600),
                    minutes: Math.floor(s % 3600 / 60),
                    seconds: s % 60
                };
                Object.keys(parts).forEach(function (unit) {
                    var node = el.querySelector('[data-unit="' + unit + '"]');
                    if (node) node.textContent = unit === 'days' ? parts[unit] : pad(parts[unit]);
                });
                el.setAttribute('data-seconds-left', s);
                if (diff === 0) {
                    el.classList.add('is-done');
                    el.dispatchEvent(new CustomEvent('countdown:done', { bubbles: true }));
                }
            });
        }

        tick();
        setInterval(tick, 250);
    })();
</script>
