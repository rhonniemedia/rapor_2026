<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('rapor:auto-generate-outcomes')
    ->cron('0 0,3,6,9,12,15,18,21 * * *')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
