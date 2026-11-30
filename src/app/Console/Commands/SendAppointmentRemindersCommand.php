<?php

namespace App\Console\Commands;

use App\Services\RecordatorioService;
use Illuminate\Console\Command;

/**
 * Programa los recordatorios 24 h antes de cada cita confirmada (RF-07).
 * Programado como cron diario.
 */
class SendAppointmentRemindersCommand extends Command
{
    protected $signature = 'citas:send-reminders';

    protected $description = 'Envía el recordatorio por correo de las citas confirmadas dentro de las próximas 24 horas.';

    public function handle(RecordatorioService $recordatorios): int
    {
        $programados = $recordatorios->programar();

        $this->info("Recordatorios programados: {$programados}.");

        return self::SUCCESS;
    }
}
