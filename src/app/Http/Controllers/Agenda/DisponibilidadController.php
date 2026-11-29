<?php

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agenda\DisponibilidadRequest;
use App\Models\Servicio;
use App\Services\AgendaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Consulta de disponibilidad para agendar una cita — RF-03.
 */
class DisponibilidadController extends Controller
{
    public function __construct(private readonly AgendaService $agenda)
    {
    }

    /** Formulario de reserva con el catálogo y sus adicionales por servicio. */
    public function index(): View
    {
        $servicios = Servicio::activos()
            ->with(['adicionalesServicio' => fn ($query) => $query->where('activo', true), 'adicionalesServicio.adicional'])
            ->orderBy('nombre')
            ->get();

        $catalogo = $servicios->mapWithKeys(fn (Servicio $servicio) => [
            $servicio->id => [
                'nombre' => $servicio->nombre,
                'precio_clp' => (int) $servicio->precio_clp,
                'duracion_min' => (int) $servicio->duracion_min,
                'adicionales' => $servicio->adicionalesServicio
                    ->filter(fn ($fila) => $fila->adicional && $fila->adicional->activo)
                    ->map(fn ($fila) => [
                        'id' => $fila->adicional_id,
                        'nombre' => $fila->adicional->nombre,
                        'precio_clp' => (int) $fila->precio_clp,
                        'duracion_min' => (int) $fila->duracion_min,
                    ])
                    ->values(),
            ],
        ]);

        return view('agenda.reservar', [
            'servicios' => $servicios,
            'catalogo' => $catalogo,
            'fechaMin' => now()->toDateString(),
        ]);
    }

    /** Slots libres de un día para un servicio (RF-03). */
    public function slots(DisponibilidadRequest $request): JsonResponse
    {
        $slots = $this->agenda->disponibilidad(
            (int) $request->integer('servicio_id'),
            Carbon::parse($request->date('fecha')),
            $request->input('adicionales', []),
        );

        return response()->json(['slots' => $slots]);
    }
}
