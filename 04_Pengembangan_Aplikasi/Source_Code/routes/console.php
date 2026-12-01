<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('eventra:sync-status', function () {
    $n = \App\Models\Event::syncStatuses();
    $this->info("Status event diperbarui: {$n}");
})->purpose('Sinkronkan status event berdasarkan waktu');

Illuminate\Support\Facades\Schedule::command('eventra:sync-status')->everyMinute();
