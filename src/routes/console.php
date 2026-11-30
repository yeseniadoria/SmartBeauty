<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RF-05 · RT-04: expira las ofertas de lista de espera vencidas y reasigna el cupo cada 60 s.
Schedule::command('waitlist:expire-offers')
    ->everyMinute()
    ->withoutOverlapping();

// RF-06: proyecta los ciclos de retoque y marca los recordatorios del horizonte (cron diario).
Schedule::command('retouch:scan-daily')
    ->dailyAt('07:00')
    ->withoutOverlapping();

// RF-07: envía el recordatorio 24 h antes de cada cita confirmada (cron diario).
Schedule::command('citas:send-reminders')
    ->dailyAt('08:00')
    ->withoutOverlapping();
