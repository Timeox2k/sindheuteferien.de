<footer {{ $attributes->class('') }}>
    <span>
        &copy; {{ date('Y') }} SindHeuteFerien.de – Alle Angaben ohne Gewähr.
    </span>
    <span>
        Datenquelle:
        <a href="https://www.kmk.org" target="_blank" rel="noopener noreferrer">Kultusministerkonferenz (KMK)</a>
    </span>
    <nav>
        @if(config('services.whatsapp.channel_url'))
            <a href="{{ config('services.whatsapp.channel_url') }}" target="_blank" rel="noopener">WhatsApp-Kanal</a>
        @endif
        <a href="{{ route('countdown.weihnachten') }}">Weihnachts-Countdown</a>
        <a href="{{ route('countdown.silvester') }}">Silvester-Countdown</a>
        <a href="{{ route('impressum') }}">Impressum</a>
        <a href="{{ route('datenschutz') }}">Datenschutz</a>
        <a href="{{ route('github') }}">GitHub</a>
    </nav>
</footer>
