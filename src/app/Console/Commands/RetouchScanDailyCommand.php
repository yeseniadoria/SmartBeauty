<?php

namespace App\Console\Commands;

use App\Services\RetoqueService;
use Illuminate\Console\Command;

/**
 * Genera los ciclos de retoque de las citas finalizadas y marca los
 * recordatorios del horizonte vigente (RF-06). Programado como cron diario.
 */
class RetouchScanDailyCommand extends Command
{
    protected $signature = 'retouch:scan-daily';

    protected $description = 'Proyecta los ciclos de retoque y marca los recordatorios dentro del horizonte configurado.';

    public function handle(RetoqueService $retoque): int
    {
        $creados = $retoque->registrarCiclosDeCitasFinalizadas();
        $marcados = $retoque->marcarRecordatorios();

        $this->info("Ciclos generados: {$creados}. Recordatorios marcados: {$marcados}.");

        return self::SUCCESS;
    }
}
