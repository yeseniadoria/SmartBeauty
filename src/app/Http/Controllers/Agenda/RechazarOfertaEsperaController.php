<?php

namespace App\Http\Controllers\Agenda;

use App\Exceptions\OfertaNoDisponibleException;
use App\Http\Controllers\Controller;
use App\Models\OfertaEspera;
use App\Services\ListaEsperaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RechazarOfertaEsperaController extends Controller
{
    public function __invoke(
        Request $request,
        string $uuid,
        ListaEsperaService $listaEspera,
    ): RedirectResponse {
        $cliente = $request->user()->cliente;

        abort_unless($cliente, 403, 'La cuenta no tiene perfil de clienta.');

        $oferta = OfertaEspera::where('uuid_firma', $uuid)
            ->whereHas('listaEspera', fn ($query) => $query->where('cliente_id', $cliente->id))
            ->firstOrFail();

        try {
            $listaEspera->rechazar($oferta);
        } catch (OfertaNoDisponibleException $exception) {
            return redirect()
                ->route('lista-espera.index')
                ->withErrors(['oferta' => $exception->getMessage()]);
        }

        return redirect()
            ->route('lista-espera.index')
            ->with('status', 'Descartamos el cupo ofrecido. Se ofrecerá a la siguiente clienta en espera.');
    }
}
