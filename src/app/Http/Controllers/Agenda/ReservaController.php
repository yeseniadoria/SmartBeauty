<?php

namespace App\Http\Controllers\Agenda;

use App\Exceptions\SlotNoDisponibleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Agenda\ReservaRequest;
use App\Services\ProgramarConfirmacionCitaService;
use App\Services\ReservaService;
use Illuminate\Http\RedirectResponse;

/**
 * Alta de reservas — RF-03.
 */
class ReservaController extends Controller
{
    public function __construct(
        private readonly ReservaService $reservaService,
        private readonly ProgramarConfirmacionCitaService $programarConfirmacion,
    ) {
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

        $correoProgramado = $this->programarConfirmacion->programar($cita);
        $mensaje = 'Reserva creada para el '.$cita->fecha_inicio->format('d/m/Y H:i').'. ';
        $mensaje .= $correoProgramado
            ? 'Te enviaremos un correo con el enlace para confirmarla.'
            : 'No pudimos programar el correo de confirmación. Contacta al salón para confirmarla.';

        return redirect()
            ->route('mis-citas.index')
            ->with('status', $mensaje);
    }
}
