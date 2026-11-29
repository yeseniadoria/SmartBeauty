<?php

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Services\ProgramarConfirmacionCitaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReenviarConfirmacionCitaController extends Controller
{
    public function __invoke(
        Request $request,
        string $uuid,
        ProgramarConfirmacionCitaService $programarConfirmacion,
    ): RedirectResponse {
        $cliente = $request->user()->cliente;

        abort_unless($cliente, 403, 'La cuenta no tiene perfil de clienta.');

        $cita = Cita::where('uuid', $uuid)
            ->where('cliente_id', $cliente->id)
            ->firstOrFail();

        if (
            $cita->estado !== Cita::ESTADO_PENDIENTE_CONFIRMACION
            || ! $cita->fecha_inicio->isFuture()
        ) {
            return redirect()
                ->route('mis-citas.index')
                ->withErrors(['cita' => 'Solo se puede reenviar el correo de una reserva futura pendiente.']);
        }

        if (! $programarConfirmacion->programar($cita)) {
            return redirect()
                ->route('mis-citas.index')
                ->withErrors(['cita' => 'No pudimos programar el correo. Contacta al salón para confirmar tu reserva.']);
        }

        return redirect()
            ->route('mis-citas.index')
            ->with('status', 'Solicitamos el reenvío del correo de confirmación. Revisa tu bandeja de entrada.');
    }
}
