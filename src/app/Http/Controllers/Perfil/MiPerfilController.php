<?php

namespace App\Http\Controllers\Perfil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\PerfilProfesionalRequest;
use App\Services\UsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Perfil propio del especialista — color de agenda (RF-01).
 */
class MiPerfilController extends Controller
{
    public function edit(Request $request): View
    {
        $profesional = $request->user()->profesional;

        abort_if($profesional === null, 404);

        return view('perfil.mi-perfil', [
            'usuario' => $request->user(),
            'profesional' => $profesional,
        ]);
    }

    public function update(PerfilProfesionalRequest $request, UsuarioService $usuarios): RedirectResponse
    {
        $usuarios->actualizarPerfilProfesional($request->user(), $request->validated());

        return redirect()
            ->route('perfil.edit')
            ->with('status', 'Color de agenda actualizado.');
    }
}
