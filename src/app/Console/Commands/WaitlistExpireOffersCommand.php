<?php

namespace App\Console\Commands;

use App\Services\ListaEsperaService;
use Illuminate\Console\Command;

/**
 * Expira las ofertas de lista de espera vencidas y reasigna el cupo (RF-05 · RT-04).
 *
 * Programado cada 60 s en el contenedor `scheduler`.
 */
class WaitlistExpireOffersCommand extends Command
{
    protected $signature = 'waitlist:expire-offers';

    protected $description = 'Expira las ofertas de lista de espera vencidas y despacha el cupo al siguiente en la cola.';

    public function handle(ListaEsperaService $listaEspera): int
    {
        $procesadas = $listaEspera->expirarOfertasVencidas();

        $this->info("Ofertas vencidas procesadas: {$procesadas}.");

        return self::SUCCESS;
    }
}
