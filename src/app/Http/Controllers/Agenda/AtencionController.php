<?php

namespace App\Http\Controllers\Agenda;

use App\Exceptions\TransicionCitaInvalidaException;
use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Services\AtencionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Máquina de estados de la cita desde la agenda de la profesional — RF-03/RF-04.
 */
class AtencionController extends Controller
{
    public function __construct(private readonly AtencionService $atencionService)
    {
    }

    public function iniciar(Request $request, Cita $cita): RedirectResponse
    {
        return $this->transicionar(
            $request,
            $cita,
            fn (): Cita => $this->atencionService->iniciar($cita),
            'Atención iniciada.',
        );
    }

    public function finalizar(Request $request, Cita $cita): RedirectResponse
    {
        return $this->transicionar(
            $request,
            $cita,
            fn (): Cita => $this->atencionService->finalizar($cita),
            'Atención finalizada.',
        );
    }

    public function noShow(Request $request, Cita $cita): RedirectResponse
    {
        return $this->transicionar(
            $request,
            $cita,
            fn (): Cita => $this->atencionService->registrarNoShow($cita, $request->user()->id),
            'Se registró la inasistencia de la clienta.',
        );
    }

    /**
     * Autoriza la propiedad de la cita, ejecuta la transición y redirige con el
     * mensaje correspondiente.
     *
     * @param  \Closure(): Cita  $transicion
     */
    private function transicionar(Request $request, Cita $cita, \Closure $transicion, string $mensaje): RedirectResponse
    {
        $profesional = $request->user()->profesional;

        abort_unless($profesional && $cita->profesional_id === $profesional->id, 403);

        try {
            $transicion();
        } catch (TransicionCitaInvalidaException $exception) {
            return redirect()
                ->route('agenda.index')
                ->withErrors(['atencion' => $exception->getMessage()]);
        }

        return redirect()
            ->route('agenda.index')
            ->with('status', $mensaje);
    }
}
