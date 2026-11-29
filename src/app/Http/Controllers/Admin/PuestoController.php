<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PuestoRequest;
use App\Models\Puesto;
use App\Services\PuestoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Gestión paramétrica de puestos físicos — RF-02.
 */
class PuestoController extends Controller
{
    public function __construct(private readonly PuestoService $puestoService)
    {
    }

    public function index(): View
    {
        return view('admin.puestos.index', [
            'puestos' => $this->puestoService->listarTodos(),
        ]);
    }

    public function store(PuestoRequest $request): RedirectResponse
    {
        $this->puestoService->crear($request->validated());

        return redirect()->back()->with('status', 'Puesto registrado correctamente.');
    }

    public function update(PuestoRequest $request, Puesto $puesto): RedirectResponse
    {
        $this->puestoService->actualizar($puesto, $request->validated());

        return redirect()->back()->with('status', 'Puesto actualizado correctamente.');
    }

    public function deshabilitar(Puesto $puesto): RedirectResponse
    {
        $this->puestoService->deshabilitar($puesto);

        return redirect()->back()->with('status', 'Puesto deshabilitado.');
    }

    public function habilitar(Puesto $puesto): RedirectResponse
    {
        $this->puestoService->habilitar($puesto);

        return redirect()->back()->with('status', 'Puesto habilitado.');
    }
}
