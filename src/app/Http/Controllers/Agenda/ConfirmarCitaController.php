<?php

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Services\ConfirmarCitaService;
use Illuminate\View\View;

class ConfirmarCitaController extends Controller
{
    public function __invoke(string $uuid, ConfirmarCitaService $confirmarCita): View
    {
        $resultado = $confirmarCita->confirmar($uuid);

        return view('agenda.confirmacion', compact('resultado'));
    }
}
