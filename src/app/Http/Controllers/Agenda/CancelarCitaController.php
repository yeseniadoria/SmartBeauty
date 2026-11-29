<?php

namespace App\Http\Controllers\Agenda;

use App\Exceptions\CitaNoCancelableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Agenda\CancelarCitaRequest;
use App\Models\Cita;
use App\Services\CancelacionService;
use Illuminate\Http\RedirectResponse;

class CancelarCitaController extends Controller
{
    public function __construct(private readonly CancelacionService $cancelacionService)
    {
    }

    public function __invoke(CancelarCitaRequest $request, string $uuid): RedirectResponse
    {
        $cliente = $request->user()->cliente;

        abort_unless($cliente, 403, 'La cuenta no tiene perfil de clienta.');

        try {
            $cita = $this->cancelacionService->cancelar(
                $uuid,
                $cliente,
                $request->validated('motivo'),
            );
        } catch (CitaNoCancelableException $exception) {
            return redirect()
                ->route('mis-citas.index')
                ->withErrors(['cita' => $exception->getMessage()]);
        }

        $mensaje = $cita->estado === Cita::ESTADO_CANCELACION_TARDIA
            ? 'La cita fue cancelada con poca anticipación y quedó registrada para seguimiento.'
            : 'La cita fue cancelada correctamente.';

        return redirect()
            ->route('mis-citas.index')
            ->with('status', $mensaje);
    }
}
