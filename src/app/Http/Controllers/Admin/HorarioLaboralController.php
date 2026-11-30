<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HorarioLaboralRequest;
use App\Models\HorarioLaboral;
use App\Services\HorarioLaboralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Gestión de horarios laborales por profesional — RF-03 / RN-22.
 */
class HorarioLaboralController extends Controller
{
    public function __construct(private readonly HorarioLaboralService $horarioService)
    {
    }

    public function index(): View
    {
        return view('admin.horarios.index', [
            'profesionales' => $this->horarioService->listarPorProfesional(),
        ]);
    }

    public function store(HorarioLaboralRequest $request): RedirectResponse
    {
        $this->horarioService->crear($request->validated());

        return redirect()->back()->with('status', 'Bloque horario registrado.');
    }

    public function update(HorarioLaboralRequest $request, HorarioLaboral $horario): RedirectResponse
    {
        $this->horarioService->actualizar($horario, $request->validated());

        return redirect()->back()->with('status', 'Bloque horario actualizado.');
    }

    public function destroy(HorarioLaboral $horario): RedirectResponse
    {
        $this->horarioService->eliminar($horario);

        return redirect()->back()->with('status', 'Bloque horario eliminado.');
    }
}
