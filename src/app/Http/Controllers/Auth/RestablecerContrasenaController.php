<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Restablecimiento de contraseña mediante enlace firmado enviado por correo.
 *
 * El enlace es temporal (1 hora) e incluye la firma de Laravel para
 * evitar su manipulación.
 */
class RestablecerContrasenaController extends Controller
{
    public function show(Request $request, int $id): View|RedirectResponse
    {
        if (! URL::hasValidSignature($request)) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'El enlace de recuperación es inválido o ha expirado.']);
        }

        $usuario = User::find($id);

        if ($usuario === null) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'El enlace de recuperación es inválido.']);
        }

        return view('auth.restablecer-contrasena', [
            'userId' => $usuario->id,
            'signedUrl' => $request->fullUrl(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'contrasena' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Valida nuevamente la firma del enlace.
        if (! URL::hasValidSignature($request)) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'El enlace de recuperación es inválido o ha expirado.']);
        }

        $usuario = User::findOrFail($id);

        $usuario->forceFill([
            'password_hash' => Hash::make($request->input('contrasena')),
        ])->save();

        return redirect()
            ->route('login')
            ->with('status', 'Contraseña actualizada. Ahora puedes iniciar sesión.');
    }
}
