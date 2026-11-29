<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServicioRequest;
use App\Models\Adicional;
use App\Models\Servicio;
use App\Services\ServicioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Gestión paramétrica del catálogo de servicios — RF-02.
 */
class ServicioController extends Controller
{
    public function __construct(private readonly ServicioService $servicioService)
    {
    }

    public function index(): View
    {
        return view('admin.servicios.index', [
            'servicios' => $this->servicioService->listarTodos(),
            'adicionales' => Adicional::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(ServicioRequest $request): RedirectResponse
    {
        $this->servicioService->crear($request->validated());

        return redirect()->back()->with('status', 'Servicio registrado correctamente.');
    }

    public function update(ServicioRequest $request, Servicio $servicio): RedirectResponse
    {
        $this->servicioService->actualizar($servicio, $request->validated());

        return redirect()->back()->with('status', 'Servicio actualizado correctamente.');
    }

    public function deshabilitar(Servicio $servicio): RedirectResponse
    {
        $this->servicioService->deshabilitar($servicio);

        return redirect()->back()->with('status', 'Servicio deshabilitado.');
    }

    public function habilitar(Servicio $servicio): RedirectResponse
    {
        $this->servicioService->habilitar($servicio);

        return redirect()->back()->with('status', 'Servicio habilitado.');
    }
}
