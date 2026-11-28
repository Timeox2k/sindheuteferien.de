<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Keep holiday data fresh (new years, changed dates, variant notes) for the current and next 4 years.
foreach (range(0, 4) as $offset) {
    Schedule::command('app:import-school-holidays', ['--year' => now()->year + $offset])
        ->weeklyOn(1, '03:' . str_pad((string)($offset * 5), 2, '0', STR_PAD_LEFT))
        ->timezone('Europe/Berlin')
        ->withoutOverlapping();
}

// Sunday evening: weekly WhatsApp channel post to Discord for copy & paste.
Schedule::command('app:whatsapp-weekly', ['--discord'])
    ->weeklyOn(0, '18:00')
    ->timezone('Europe/Berlin')
    ->when(fn() => filled(config('services.whatsapp.discord_webhook_url')));

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
