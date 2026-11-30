<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ListaEspera;
use App\Models\OfertaEspera;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lista de espera global y ofertas de cupo — supervisión administrativa (RF-05).
 */
class ListaEsperaAdminController extends Controller
{
    /** Estados visibles de la inscripción, usados también como filtro de la vista. */
    public const ESTADOS = [
        ListaEspera::ESTADO_EN_COLA,
        ListaEspera::ESTADO_OFERTADO,
        ListaEspera::ESTADO_EXPIRADO,
        ListaEspera::ESTADO_CONFIRMADO,
        ListaEspera::ESTADO_RETIRADO,
    ];

    public function index(Request $request): View
    {
        $estado = $request->string('estado')->toString();
        $estado = in_array($estado, self::ESTADOS, true) ? $estado : null;

        $inscripciones = ListaEspera::query()
            ->with(['cliente.usuario', 'servicio'])
            ->when($estado, fn ($query) => $query->where('estado', $estado))
            ->orderBy('fecha_objetivo')
            ->orderBy('orden')
            ->get();

        $ofertas = OfertaEspera::query()
            ->with(['listaEspera.cliente.usuario', 'listaEspera.servicio', 'cita.profesional.usuario'])
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return view('admin.lista-espera.index', [
            'inscripciones' => $inscripciones,
            'ofertas' => $ofertas,
            'estado' => $estado,
            'estados' => self::ESTADOS,
        ]);
    }
}
