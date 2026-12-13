<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Bersihkan notifikasi yang sudah kedaluwarsa secara berkala.
Schedule::call(function () {
    DB::table('admin_notifications')
        ->where('expires_at', '<=', now())
        ->delete();
})
    ->name('cleanup-expired-admin-notifications')
    ->everyMinute()
    ->withoutOverlapping();
