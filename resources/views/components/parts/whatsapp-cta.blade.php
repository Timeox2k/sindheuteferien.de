@if(config('services.whatsapp.channel_url'))
    <aside {{ $attributes->merge(['class' => 'whatsapp-cta']) }} aria-label="WhatsApp-Kanal">
        <div class="whatsapp-cta-text">
            <strong>📲 Ferien-Erinnerungen auf WhatsApp</strong>
            <span>Jeden Sonntag der Ferien-Überblick für die neue Woche – für alle 16 Bundesländer.</span>
        </div>
        <a href="{{ config('services.whatsapp.channel_url') }}" class="whatsapp-cta-button" target="_blank" rel="noopener">
            Kanal folgen
        </a>
    </aside>
@endif
