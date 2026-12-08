<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Klaim ulang BPJS yang tertunda (butuh `php artisan schedule:work` / cron di server).
Illuminate\Support\Facades\Schedule::command('bpjs:retry')->everyFifteenMinutes();
