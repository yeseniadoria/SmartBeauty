<?php

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Listado de citas de la clienta autenticada — RF-03.
 */
class MisCitasController extends Controller
{
    public function index(Request $request): View
    {
        $cliente = $request->user()->cliente;

        /** @var Collection<int, Cita> $citas */
        $citas = $cliente
            ? Cita::with(['servicio', 'profesional.usuario', 'adicionales.adicional'])
                ->where('cliente_id', $cliente->id)
                ->orderByDesc('fecha_inicio')
                ->get()
            : collect();

        return view('agenda.mis-citas', ['citas' => $citas]);
    }
}
