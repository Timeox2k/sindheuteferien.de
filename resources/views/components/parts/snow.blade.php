@props(['flakes' => 28])
{{-- Decorative snowfall; positions are deterministic so the markup stays cache-friendly. --}}
<div class="snow" aria-hidden="true">
    @for($i = 0; $i < $flakes; $i++)
        @php
            $left = ($i * 37) % 100;
            $size = 3 + ($i * 7) % 5;
            $duration = 6 + ($i * 5) % 7;
            $delay = -(($i * 13) % 12);
        @endphp
        <span style="left: {{ $left }}%; width: {{ $size }}px; height: {{ $size }}px; animation-duration: {{ $duration }}s; animation-delay: {{ $delay }}s;"></span>
    @endfor
</div>
