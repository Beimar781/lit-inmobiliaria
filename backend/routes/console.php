<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Los pagos con tarjeta que quedaron pendientes (checkout abandonado) se cierran cada hora. Requiere que corra el programador
// (php artisan schedule:work, o un cron con schedule:run cada minuto).
Schedule::command('pagos:expirar-pendientes')->hourly()->withoutOverlapping();
