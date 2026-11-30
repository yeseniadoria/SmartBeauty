<?php

namespace App\Console\Commands;

use App\Services\RetoqueService;
use Illuminate\Console\Command;

/**
 * Genera los ciclos de retoque y encola correos para los ciclos dentro del
 * horizonte vigente (RF-06). Programado como cron diario.
 */
class RetouchScanDailyCommand extends Command
{
    protected $signature = 'retouch:scan-daily';

    protected $description = 'Proyecta ciclos de retoque y encola los correos de recordatorio correspondientes.';

    public function handle(RetoqueService $retoque): int
    {
        $creados = $retoque->registrarCiclosDeCitasFinalizadas();
        $programados = $retoque->programarRecordatorios();

        $this->info("Ciclos generados: {$creados}. Correos de retoque encolados: {$programados}.");

        return self::SUCCESS;
    }
}
