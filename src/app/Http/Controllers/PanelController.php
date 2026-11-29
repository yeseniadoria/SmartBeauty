<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Panel inicial: contenido según el rol del usuario (RF-01).
 */
class PanelController extends Controller
{
    public function index(Request $request): View
    {
        return view('panel', [
            'usuario' => $request->user(),
        ]);
    }
}
