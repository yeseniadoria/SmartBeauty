<?php

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Models\ListaEspera;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lista de espera de la clienta autenticada — RF-05.
 */
class ListaEsperaController extends Controller
{
    public function index(Request $request): View
    {
        $cliente = $request->user()->cliente;

        $inscripciones = $cliente
            ? ListaEspera::with(['servicio', 'ofertas.cita.servicio', 'ofertas.cita.profesional.usuario'])
                ->where('cliente_id', $cliente->id)
                ->orderByDesc('created_at')
                ->get()
            : collect();

        return view('agenda.lista-espera', [
            'inscripciones' => $inscripciones,
            'servicios' => Servicio::activos()->orderBy('nombre')->get(),
            'fechaMin' => now()->toDateString(),
        ]);
    }
}
