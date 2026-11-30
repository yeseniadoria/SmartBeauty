<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\RegistroIncidente;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ficha e historial de clientas — RF-01 / RF-06.
 */
class ClienteAdminController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim($request->string('buscar')->toString());

        $clientes = Cliente::query()
            ->with('usuario')
            ->withCount('citas')
            ->when($buscar !== '', fn ($query) => $query->whereHas('usuario', fn ($usuario) => $usuario
                ->where('nombre', 'like', "%{$buscar}%")
                ->orWhere('email', 'like', "%{$buscar}%")))
            ->orderBy('id')
            ->get();

        return view('admin.clientes.index', [
            'clientes' => $clientes,
            'buscar' => $buscar,
        ]);
    }

    public function show(Cliente $cliente): View
    {
        $cliente->load('usuario');

        $citas = $cliente->citas()
            ->with(['servicio', 'profesional.usuario', 'puesto'])
            ->orderByDesc('fecha_inicio')
            ->get();

        $ciclos = $cliente->ciclosRetoque()
            ->with('servicio')
            ->orderByDesc('fecha_estimada')
            ->get();

        $incidentes = RegistroIncidente::query()
            ->where('entidad_ref_tipo', 'CITA')
            ->whereIn('entidad_ref_id', $citas->pluck('id'))
            ->orderByDesc('created_at')
            ->get();

        return view('admin.clientes.show', [
            'cliente' => $cliente,
            'citas' => $citas,
            'ciclos' => $ciclos,
            'incidentes' => $incidentes,
        ]);
    }
}
