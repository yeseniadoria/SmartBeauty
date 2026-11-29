<?php

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agenda\InscribirListaEsperaRequest;
use App\Services\ListaEsperaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

class InscribirListaEsperaController extends Controller
{
    public function __invoke(
        InscribirListaEsperaRequest $request,
        ListaEsperaService $listaEspera,
    ): RedirectResponse {
        $cliente = $request->user()->cliente;

        abort_unless($cliente, 403, 'La cuenta no tiene perfil de clienta.');

        $listaEspera->inscribir(
            $cliente,
            $request->integer('servicio_id'),
            Carbon::parse($request->date('fecha_objetivo')),
        );

        return redirect()
            ->route('lista-espera.index')
            ->with('status', 'Te inscribimos en la lista de espera. Te avisaremos por correo si se libera un cupo.');
    }
}
