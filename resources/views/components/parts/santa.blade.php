@props(['size' => 160])
{{-- Original illustration: a round, smiling Santa face with a floppy hat. --}}
<svg {{ $attributes->merge(['class' => 'santa']) }} width="{{ $size }}" height="{{ round($size * 1.05) }}" viewBox="0 0 200 210" role="img" aria-label="Lächelnder Weihnachtsmann" xmlns="http://www.w3.org/2000/svg">
    {{-- hat --}}
    <path d="M45 94 Q58 30 118 22 Q160 18 172 62 Q152 42 132 50 Q152 72 156 94 Z" fill="#dc2626"/>
    <path d="M118 22 Q160 18 172 62 Q158 46 140 46 Q132 30 118 22 Z" fill="#b91c1c"/>
    {{-- face --}}
    <circle cx="100" cy="124" r="42" fill="#fde2c8"/>
    {{-- brim & pom-pom --}}
    <rect x="38" y="84" width="124" height="24" rx="12" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
    <circle class="santa-pom" cx="172" cy="64" r="13" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
    {{-- beard --}}
    <path d="M56 124 Q48 170 78 190 Q100 206 122 190 Q152 170 144 124 Q132 152 100 152 Q68 152 56 124 Z" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
    {{-- eyes (closed, happy) --}}
    <path d="M77 116 Q84 108 91 116" fill="none" stroke="#1e293b" stroke-width="3.5" stroke-linecap="round"/>
    <path d="M109 116 Q116 108 123 116" fill="none" stroke="#1e293b" stroke-width="3.5" stroke-linecap="round"/>
    {{-- cheeks --}}
    <circle cx="72" cy="131" r="8" fill="#fca5a5" opacity="0.75"/>
    <circle cx="128" cy="131" r="8" fill="#fca5a5" opacity="0.75"/>
    {{-- mouth, moustache, nose --}}
    <ellipse cx="100" cy="158" rx="6" ry="4" fill="#be123c"/>
    <ellipse cx="87" cy="144" rx="15" ry="8" fill="#ffffff" stroke="#e2e8f0" stroke-width="2" transform="rotate(-12 87 144)"/>
    <ellipse cx="113" cy="144" rx="15" ry="8" fill="#ffffff" stroke="#e2e8f0" stroke-width="2" transform="rotate(12 113 144)"/>
    <circle cx="100" cy="133" r="7.5" fill="#f4a38c"/>
    <circle cx="97.5" cy="130.5" r="2.2" fill="#ffffff" opacity="0.7"/>
</svg>
