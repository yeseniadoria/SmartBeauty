<?php

namespace App\Http\Controllers\Agenda;

use App\Exceptions\OfertaNoDisponibleException;
use App\Http\Controllers\Controller;
use App\Models\OfertaEspera;
use App\Services\ListaEsperaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AceptarOfertaEsperaController extends Controller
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
            $listaEspera->aceptar($oferta);
        } catch (OfertaNoDisponibleException $exception) {
            return redirect()
                ->route('lista-espera.index')
                ->withErrors(['oferta' => $exception->getMessage()]);
        }

        return redirect()
            ->route('mis-citas.index')
            ->with('status', '¡Listo! Reservamos el cupo a tu nombre. Revisa tus citas.');
    }
}
