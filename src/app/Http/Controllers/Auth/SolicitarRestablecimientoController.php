<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\EnviarRestablecimientoContrasena;
use App\Models\CorreoLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Solicitud de recuperación de contraseña por correo electrónico.
 *
 * No revela si el correo existe en el sistema (seguridad): siempre
 * muestra el mismo mensaje de confirmación.
 */
class SolicitarRestablecimientoController extends Controller
{
    public function create(): View
    {
        return view('auth.olvide-contrasena');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:150'],
        ]);

        $usuario = User::where('email', $request->input('email'))->first();

        if ($usuario !== null) {
            $uuid = (string) Str::uuid();

            $correo = CorreoLog::create([
                'uuid_firma' => $uuid,
                'tipo' => 'RESTAURACION_CONTRASENA',
                'destinatario' => $usuario->email,
                'origen_tipo' => 'USUARIO',
                'origen_id' => $usuario->id,
                'estado' => 'PENDIENTE',
                'intentos' => 0,
            ]);

            EnviarRestablecimientoContrasena::dispatch($correo->id, $usuario->id);
        }

        return redirect()
            ->route('password.request')
            ->with('status', 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.');
    }
}
