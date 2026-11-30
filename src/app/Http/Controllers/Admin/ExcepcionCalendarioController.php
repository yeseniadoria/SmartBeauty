<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExcepcionCalendarioRequest;
use App\Models\ExcepcionCalendario;
use App\Models\Profesional;
use App\Services\ExcepcionCalendarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Gestión de excepciones de calendario (cierres, aperturas extraordinarias) — RF-03 / RN-22.
 */
class ExcepcionCalendarioController extends Controller
{
    public function __construct(private readonly ExcepcionCalendarioService $excepcionService)
    {
    }

    public function index(): View
    {
        return view('admin.excepciones.index', [
            'excepciones' => $this->excepcionService->listar(),
            'profesionales' => Profesional::with('usuario')->where('activo', true)->get(),
        ]);
    }

    public function store(ExcepcionCalendarioRequest $request): RedirectResponse
    {
        $this->excepcionService->crear($request->validated());

        return redirect()->back()->with('status', 'Excepción de calendario registrada.');
    }

    public function update(ExcepcionCalendarioRequest $request, ExcepcionCalendario $excepcion): RedirectResponse
    {
        $this->excepcionService->actualizar($excepcion, $request->validated());

        return redirect()->back()->with('status', 'Excepción de calendario actualizada.');
    }

    public function deshabilitar(ExcepcionCalendario $excepcion): RedirectResponse
    {
        $this->excepcionService->deshabilitar($excepcion);

        return redirect()->back()->with('status', 'Excepción desactivada.');
    }

    public function habilitar(ExcepcionCalendario $excepcion): RedirectResponse
    {
        $this->excepcionService->habilitar($excepcion);

        return redirect()->back()->with('status', 'Excepción activada.');
    }
}
