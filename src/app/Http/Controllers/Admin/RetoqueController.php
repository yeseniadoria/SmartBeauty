<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CicloRetoque;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Listado de ciclos de retoque y fidelización — RF-06.
 */
class RetoqueController extends Controller
{
    /** Estados visibles del ciclo, usados también como filtro de la vista. */
    public const ESTADOS = [
        CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO,
        CicloRetoque::ESTADO_RECORDADO,
        CicloRetoque::ESTADO_ATENDIDO,
        CicloRetoque::ESTADO_DESCARTADO,
    ];

    public function index(Request $request): View
    {
        $estado = $request->string('estado')->toString();
        $estado = in_array($estado, self::ESTADOS, true) ? $estado : null;

        $ciclos = CicloRetoque::query()
            ->with(['cliente.usuario', 'servicio'])
            ->when($estado, fn ($query) => $query->where('estado', $estado))
            ->orderBy('fecha_estimada')
            ->get();

        return view('admin.retoques.index', [
            'ciclos' => $ciclos,
            'estado' => $estado,
            'estados' => self::ESTADOS,
        ]);
    }
}
