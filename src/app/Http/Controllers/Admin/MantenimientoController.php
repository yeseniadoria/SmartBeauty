<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Panel de mantenimiento y estado del sistema.
 * Muestra salud de la cola de trabajos, información del entorno
 * y versión de los componentes (PHP, Laravel, MySQL).
 */
class MantenimientoController extends Controller
{
    public function index(): View
    {
        $jobsPendientes = DB::table('jobs')->count();
        $jobsFallidos = DB::table('failed_jobs')->count();

        $colaActiva = $jobsPendientes === 0
            ? 'sin trabajos pendientes'
            : "{$jobsPendientes} trabajo(s) pendiente(s)";

        return view('admin.mantenimiento.index', [
            'jobsPendientes' => $jobsPendientes,
            'jobsFallidos'   => $jobsFallidos,
            'colaActiva'     => $colaActiva,
            'sistema'        => $this->infoSistema(),
        ]);
    }

    /**
     * Recopila información del entorno y versiones.
     *
     * @return array<string, string>
     */
    private function infoSistema(): array
    {
        $versionMysql = '—';
        try {
            $versionMysql = DB::select('SELECT VERSION() AS v')[0]->v ?? '—';
        } catch (\Throwable) {
            // La conexión puede no estar disponible en algunos entornos de testing.
        }

        return [
            'PHP'          => PHP_VERSION,
            'Laravel'      => app()->version(),
            'Base de datos'=> $versionMysql,
            'Entorno'      => config('app.env'),
            'URL'          => config('app.url'),
            'Driver de cola' => config('queue.default'),
            'Mailer'       => config('mail.default'),
        ];
    }
}
