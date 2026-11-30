<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Tablero de control de rendimiento operativo y ocupación — RF-09.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard)
    {
    }

    public function index(Request $request): View
    {
        $desde = $this->fechaValida($request->string('desde')->toString())
            ?? now()->startOfMonth()->toDateString();
        $hasta = $this->fechaValida($request->string('hasta')->toString())
            ?? now()->endOfMonth()->toDateString();

        if (Carbon::parse($desde)->gt(Carbon::parse($hasta))) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $metricas = $this->dashboard->metricas(Carbon::parse($desde), Carbon::parse($hasta));

        return view('admin.dashboard.index', [
            'metricas' => $metricas,
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }

    /** Acepta solo fechas ISO Y-m-d válidas; cualquier otro valor se ignora. */
    private function fechaValida(string $valor): ?string
    {
        if ($valor === '') {
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor ? $valor : null;
    }
}
