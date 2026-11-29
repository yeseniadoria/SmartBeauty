<?php

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Agenda del profesional autenticado — RF-03.
 */
class MiAgendaController extends Controller
{
    public function index(Request $request): View
    {
        $profesional = $request->user()->profesional;

        /** @var Collection<int, Cita> $citas */
        $citas = $profesional
            ? Cita::with(['cliente.usuario', 'servicio', 'puesto'])
                ->where('profesional_id', $profesional->id)
                ->whereDate('fecha_inicio', '>=', now()->toDateString())
                ->orderBy('fecha_inicio')
                ->get()
            : collect();

        return view('agenda.mi-agenda', [
            'profesional' => $profesional,
            'citas' => $citas,
        ]);
    }
}
