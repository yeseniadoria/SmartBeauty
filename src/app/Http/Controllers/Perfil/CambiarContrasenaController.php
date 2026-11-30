<?php

namespace App\Http\Controllers\Perfil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\CambiarContrasenaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Cambio de contraseña propio del usuario autenticado.
 *
 * Disponible para todos los roles (ADMIN, PROFESIONAL, CLIENTE).
 */
class CambiarContrasenaController extends Controller
{
    public function edit(Request $request): View
    {
        return view('perfil.cambiar-contrasena', [
            'usuario' => $request->user(),
        ]);
    }

    public function update(CambiarContrasenaRequest $request): RedirectResponse
    {
        $usuario = $request->user();

        $usuario->forceFill([
            'password_hash' => Hash::make($request->validated('contrasena')),
        ])->save();

        return redirect()
            ->route('perfil.contrasena.edit')
            ->with('status', 'Contraseña actualizada correctamente.');
    }
}
