<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistroRequest;
use App\Services\RegistroClienteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Registro público de clientas — RF-01.
 */
class RegistroController extends Controller
{
    public function __construct(private readonly RegistroClienteService $registroService)
    {
    }

    public function create(): View
    {
        return view('auth.registro');
    }

    public function store(RegistroRequest $request): RedirectResponse
    {
        $usuario = $this->registroService->registrar($request->validated());

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('panel')->with('status', '¡Tu cuenta fue creada! Ya puedes reservar tu hora.');
    }
}
