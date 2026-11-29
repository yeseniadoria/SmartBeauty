<?php

namespace App\Http\Controllers\Agenda;

use App\Exceptions\SlotNoDisponibleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Agenda\ReservaRequest;
use App\Services\ReservaService;
use Illuminate\Http\RedirectResponse;

/**
 * Alta de reservas — RF-03.
 */
class ReservaController extends Controller
{
    public function __construct(private readonly ReservaService $reservaService)
    {
    }

    public function store(ReservaRequest $request): RedirectResponse
    {
        $cliente = $request->user()->cliente;

        abort_unless($cliente, 403, 'La cuenta no tiene perfil de clienta.');

        try {
            $cita = $this->reservaService->reservar($cliente, $request->validated());
        } catch (SlotNoDisponibleException $excepcion) {
            return redirect()->back()->withInput()->withErrors(['inicio' => $excepcion->getMessage()]);
        }

        return redirect()
            ->route('mis-citas.index')
            ->with('status', 'Reserva creada para el '.$cita->fecha_inicio->format('d/m/Y H:i').'. Queda pendiente de confirmación.');
    }
}
