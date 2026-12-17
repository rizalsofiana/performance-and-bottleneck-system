<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi status tugas overdue 5 menit sebelum cron n8n berjalan (08:00).
Schedule::command('tasks:sync-overdue')->dailyAt('07:55');
