<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bestari:purge-manuscripts')->hourly();

if (config('bestari.cpanel_cron_queue')) {
    Schedule::command('queue:work --stop-when-empty --tries=2 --timeout=120')
        ->everyMinute()
        ->withoutOverlapping(5);
}
