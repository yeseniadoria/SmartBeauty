<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UsuarioRequest;
use App\Models\Puesto;
use App\Models\User;
use App\Services\UsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Alta y gestión de usuarios y especialistas — RF-01.
 */
class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $usuarioService)
    {
    }

    public function index(): View
    {
        return view('admin.usuarios.index', [
            'usuarios' => $this->usuarioService->listar(),
            'puestos' => Puesto::where('activo', true)->orderBy('id')->get(),
        ]);
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $this->usuarioService->crear($request->validated());

        return redirect()->back()->with('status', 'Usuario creado correctamente.');
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        // Evita que la administradora se quite a sí misma el acceso (auto-bloqueo).
        if ($request->user()->is($usuario) && $request->input('rol') !== 'ADMIN') {
            return redirect()->back()->withErrors([
                'rol' => 'No puedes quitarte el rol de administradora a ti misma.',
            ]);
        }

        $this->usuarioService->actualizar($usuario, $request->validated());

        return redirect()->back()->with('status', 'Usuario actualizado correctamente.');
    }

    public function deshabilitar(Request $request, User $usuario): RedirectResponse
    {
        if ($request->user()->is($usuario)) {
            return redirect()->back()->withErrors([
                'usuario' => 'No puedes deshabilitar tu propia cuenta.',
            ]);
        }

        $this->usuarioService->deshabilitar($usuario);

        return redirect()->back()->with('status', 'Usuario deshabilitado.');
    }

    public function habilitar(User $usuario): RedirectResponse
    {
        $this->usuarioService->habilitar($usuario);

        return redirect()->back()->with('status', 'Usuario habilitado.');
    }
}
