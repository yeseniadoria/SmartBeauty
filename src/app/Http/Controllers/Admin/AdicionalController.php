<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdicionalRequest;
use App\Models\Adicional;
use App\Models\Servicio;
use App\Services\AdicionalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gestión paramétrica de adicionales y su precio por servicio — RF-02.
 */
class AdicionalController extends Controller
{
    public function __construct(private readonly AdicionalService $adicionalService)
    {
    }

    public function index(): View
    {
        return view('admin.adicionales.index', [
            'adicionales' => $this->adicionalService->listarConPrecios(),
            'servicios' => Servicio::activos()->orderBy('nombre')->get(),
        ]);
    }

    public function store(AdicionalRequest $request): RedirectResponse
    {
        $this->adicionalService->crear($request->validated());

        return redirect()->back()->with('status', 'Adicional registrado correctamente.');
    }

    public function update(AdicionalRequest $request, Adicional $adicional): RedirectResponse
    {
        $this->adicionalService->actualizar($adicional, $request->validated());

        return redirect()->back()->with('status', 'Adicional actualizado correctamente.');
    }

    public function precios(Request $request, Adicional $adicional): RedirectResponse
    {
        $datos = $request->validate([
            'precios' => ['required', 'array'],
            'precios.*' => ['nullable', 'integer', 'min:0'],
        ], [
            'precios.required' => 'Debes informar al menos un precio.',
            'precios.array' => 'El formato de precios no es válido.',
            'precios.*.integer' => 'Cada precio debe ser un número entero en CLP.',
            'precios.*.min' => 'Los precios no pueden ser negativos.',
        ]);

        $this->adicionalService->sincronizarPrecios($adicional, $datos['precios']);

        return redirect()->back()->with('status', 'Precios actualizados correctamente.');
    }

    public function deshabilitar(Adicional $adicional): RedirectResponse
    {
        $this->adicionalService->deshabilitar($adicional);

        return redirect()->back()->with('status', 'Adicional deshabilitado.');
    }

    public function habilitar(Adicional $adicional): RedirectResponse
    {
        $this->adicionalService->habilitar($adicional);

        return redirect()->back()->with('status', 'Adicional habilitado.');
    }
}
