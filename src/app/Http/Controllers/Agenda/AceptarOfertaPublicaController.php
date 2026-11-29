<?php

namespace App\Http\Controllers\Agenda;

use App\Exceptions\OfertaNoDisponibleException;
use App\Http\Controllers\Controller;
use App\Models\OfertaEspera;
use App\Services\ListaEsperaService;
use Illuminate\View\View;

/**
 * Aceptación del cupo mediante enlace firmado del correo — RF-05.
 */
class AceptarOfertaPublicaController extends Controller
{
    public function __invoke(string $uuid, ListaEsperaService $listaEspera): View
    {
        $oferta = OfertaEspera::where('uuid_firma', $uuid)->firstOrFail();

        try {
            $listaEspera->aceptar($oferta);
            $resultado = 'aceptada';
        } catch (OfertaNoDisponibleException) {
            $resultado = 'no_disponible';
        }

        return view('agenda.oferta', compact('resultado'));
    }
}
