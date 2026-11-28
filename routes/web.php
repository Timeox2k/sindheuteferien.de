<?php

use App\Http\Controllers\CountdownController;
use App\Http\Controllers\DatenschutzController;
use App\Http\Controllers\HolidayDetailController;
use App\Http\Controllers\HolidayOverviewController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpressumController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StateController;
use App\Services\HolidayService;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name("home");
Route::get('/impressum', ImpressumController::class)->name('impressum');
Route::get('/datenschutz', DatenschutzController::class)->name('datenschutz');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-{section}.xml', [SitemapController::class, 'section'])->where('section', '[a-z0-9]+')->name('sitemap.section');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::redirect('/github', 'https://github.com/Timeox2k/sindheuteferien.de')->name('github');

// Must stay above the /{bundesland} catch-all.
// Short edge TTL (instead of "until midnight") so they don't all expire at 00:00 on New Year's Eve;
// the countdowns run in the browser, so a 60s old HTML copy still shows the right time.
Route::middleware('edge-cache:60')->group(function () {
    Route::get('/weihnachten-countdown', [CountdownController::class, 'weihnachten'])->name('countdown.weihnachten');
    Route::get('/silvester-countdown', [CountdownController::class, 'silvester'])->name('countdown.silvester');
});
Route::get('/{typ}-{jahr}', HolidayOverviewController::class)->where([
    'typ'  => implode('|', array_keys(HolidayService::OVERVIEW_TYPES)),
    'jahr' => '20[0-9]{2}',
])->name('holiday.overview');

Route::get('/{bundesland}', StateController::class)->where('bundesland', '[a-z\-]+')->name('bundesland');
Route::get('/{bundesland}/{ferien}', HolidayDetailController::class)->where([
    'bundesland' => '[a-z\-]+',
    'ferien'     => '[a-z0-9\-]+',
])->name('holiday.detail');
