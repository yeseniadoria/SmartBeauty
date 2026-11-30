<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\ListaEspera;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Panel inicial: contenido según el rol del usuario (RF-01).
 */
class PanelController extends Controller
{
    public function index(Request $request): View
    {
        $usuario = $request->user();
        $datos = [
            'usuario' => $usuario,
            'fechaHoy' => now(),
        ];

        if ($usuario->esAdmin()) {
            $citasDeHoy = Cita::query()
                ->whereDate('fecha_inicio', today())
                ->whereNotIn('estado', Cita::ESTADOS_LIBERAN_PUESTO);

            $datos += [
                'totalCitasHoy' => (clone $citasDeHoy)->count(),
                'confirmacionesPendientes' => Cita::query()
                    ->whereDate('fecha_inicio', today())
                    ->where('estado', Cita::ESTADO_PENDIENTE_CONFIRMACION)
                    ->count(),
                'personasEnEspera' => ListaEspera::query()
                    ->whereIn('estado', [ListaEspera::ESTADO_EN_COLA, ListaEspera::ESTADO_OFERTADO])
                    ->count(),
                'citasHoy' => $citasDeHoy
                    ->with(['cliente.usuario', 'profesional.usuario', 'servicio'])
                    ->orderBy('fecha_inicio')
                    ->limit(6)
                    ->get(),
            ];
        } elseif ($usuario->esProfesional()) {
            $profesional = $usuario->profesional;
            $citasHoy = Cita::query()
                ->whereDate('fecha_inicio', today())
                ->whereNotIn('estado', Cita::ESTADOS_LIBERAN_PUESTO);

            $datos['citasHoy'] = $profesional
                ? $citasHoy->where('profesional_id', $profesional->id)
                    ->with(['cliente.usuario', 'servicio'])
                    ->orderBy('fecha_inicio')
                    ->limit(8)
                    ->get()
                : collect();
        } else {
            $cliente = $usuario->cliente;
            $datos['proximaCita'] = $cliente
                ? Cita::query()
                    ->with(['profesional.usuario', 'servicio'])
                    ->where('cliente_id', $cliente->id)
                    ->where('fecha_inicio', '>=', now())
                    ->whereIn('estado', [
                        Cita::ESTADO_PENDIENTE_CONFIRMACION,
                        Cita::ESTADO_CONFIRMADA,
                        Cita::ESTADO_EN_ATENCION,
                    ])
                    ->orderBy('fecha_inicio')
                    ->first()
                : null;
        }

        return view('panel', $datos);
    }
}
