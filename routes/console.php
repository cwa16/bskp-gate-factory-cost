<?php

use App\Jobs\ProcessAttendanceSync;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// PERBAIKAN: Masukkan nama antrean sebagai parameter kedua
Schedule::job(new ProcessAttendanceSync, 'factory_cost_queue')->hourly();
