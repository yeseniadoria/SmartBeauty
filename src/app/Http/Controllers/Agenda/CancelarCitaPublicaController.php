<?php

namespace App\Http\Controllers\Agenda;

use App\Exceptions\CitaNoCancelableException;
use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Services\CancelacionService;
use Illuminate\View\View;

/**
 * Cancelación de un solo clic desde el enlace firmado del correo (RF-07 · RN-18).
 *
 * No requiere sesión: la firma del enlace garantiza que solo quien recibió el
 * correo puede cancelar la cita. Reutiliza la clasificación temporal de RF-04.
 */
class CancelarCitaPublicaController extends Controller
{
    public function __construct(private readonly CancelacionService $cancelacionService)
    {
    }

    public function __invoke(string $uuid): View
    {
        $cita = Cita::where('uuid', $uuid)->firstOrFail();

        try {
            $cancelada = $this->cancelacionService->cancelar($uuid, $cita->cliente, 'Cancelada desde el enlace del correo');
            $resultado = $cancelada->estado;
        } catch (CitaNoCancelableException) {
            $resultado = 'no_cancelable';
        }

        return view('agenda.cancelacion', compact('resultado'));
    }
}
