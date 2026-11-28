@props(['target', 'now', 'label' => null])
@php
    /** @var \Carbon\Carbon $target */
    /** @var \Carbon\Carbon $now */
    $secondsLeft = max(0, (int)$now->diffInSeconds($target, false));
    $units = [
        'days'    => [intdiv($secondsLeft, 86400), 'Tage'],
        'hours'   => [intdiv($secondsLeft % 86400, 3600), 'Stunden'],
        'minutes' => [intdiv($secondsLeft % 3600, 60), 'Minuten'],
        'seconds' => [$secondsLeft % 60, 'Sekunden'],
    ];
@endphp
<div {{ $attributes->merge(['class' => 'countdown']) }}
     data-countdown-target="{{ $target->toIso8601String() }}"
     data-seconds-left="{{ $secondsLeft }}"
     @if(request()->has('now')) data-now="{{ $now->toIso8601String() }}" @endif
     role="timer"
     @if($label) aria-label="{{ $label }}" @endif>
    @foreach($units as $unit => [$value, $unitLabel])
        <div class="countdown-unit countdown-{{ $unit }}">
            <span class="countdown-value" data-unit="{{ $unit }}">{{ $unit === 'days' ? $value : str_pad($value, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="countdown-label">{{ $unitLabel }}</span>
        </div>
    @endforeach
</div>
