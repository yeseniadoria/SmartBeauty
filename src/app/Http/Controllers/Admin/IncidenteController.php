<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistroIncidente;
use DateTimeImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Bitácora de incidentes operacionales — RF-08.
 *
 * Solo lectura: expone el listado con filtros por severidad, tipo y rango de
 * fechas. No existen endpoints de edición ni borrado (RN-21, tabla append-only).
 */
class IncidenteController extends Controller
{
    use AuthorizesRequests;

    /** Severidades admitidas, usadas también como filtro de la vista. */
    public const SEVERIDADES = ['Baja', 'Media', 'Alta'];

    /** Tipos de incidente admitidos, usados también como filtro de la vista. */
    public const TIPOS = [
        'CANCELACION_TARDIA',
        'FALLA_CORREO',
        'INASISTENCIA',
        'COLISION_AGENDA',
        'OFERTA_EXPIRADA',
        'OTRO',
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', RegistroIncidente::class);

        $severidad = $request->string('severidad')->toString();
        $severidad = in_array($severidad, self::SEVERIDADES, true) ? $severidad : null;

        $tipo = $request->string('tipo')->toString();
        $tipo = in_array($tipo, self::TIPOS, true) ? $tipo : null;

        $desde = $this->fechaValida($request->string('desde')->toString());
        $hasta = $this->fechaValida($request->string('hasta')->toString());

        $incidentes = RegistroIncidente::query()
            ->with('usuario')
            ->when($severidad, fn ($query) => $query->where('severidad', $severidad))
            ->when($tipo, fn ($query) => $query->where('tipo', $tipo))
            ->when($desde, fn ($query) => $query->whereDate('created_at', '>=', $desde))
            ->when($hasta, fn ($query) => $query->whereDate('created_at', '<=', $hasta))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.incidentes.index', [
            'incidentes' => $incidentes,
            'severidad' => $severidad,
            'tipo' => $tipo,
            'desde' => $desde,
            'hasta' => $hasta,
            'severidades' => self::SEVERIDADES,
            'tipos' => self::TIPOS,
        ]);
    }

    /** Acepta solo fechas ISO Y-m-d válidas; cualquier otro valor se ignora. */
    private function fechaValida(string $valor): ?string
    {
        if ($valor === '') {
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor ? $valor : null;
    }
}
