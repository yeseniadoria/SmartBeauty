<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\HorarioLaboral;
use App\Models\OfertaEspera;
use App\Models\Profesional;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Tablero de control de rendimiento operativo y ocupación — RF-09.
 *
 * Consolida tres métricas sobre un rango de fechas:
 *  - ocupación efectiva = horas_agendadas / (horas_disponibles × puestos_activos);
 *  - tasa de inasistencia = citas NO_SHOW / citas_totales;
 *  - ingresos recuperados = Σ ofertas_espera.precio_ofertado_clp (estado ACEPTADA).
 */
class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function metricas(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $inicio = Carbon::parse($desde)->startOfDay();
        $fin = Carbon::parse($hasta)->endOfDay();

        $puestosActivos = Profesional::where('activo', true)
            ->whereNotNull('puesto_id')
            ->count();
        $horasDisponibles = $this->horasDisponibles($inicio, $fin);
        $horasAgendadas = $this->horasAgendadas($inicio, $fin);

        $citasTotales = Cita::whereBetween('fecha_inicio', [$inicio, $fin])->count();
        $citasNoShow = Cita::whereBetween('fecha_inicio', [$inicio, $fin])
            ->where('estado', Cita::ESTADO_NO_SHOW)
            ->count();

        $ingresosRecuperados = (int) OfertaEspera::where('estado', OfertaEspera::ESTADO_ACEPTADA)
            ->whereBetween('resuelta_en', [$inicio, $fin])
            ->sum('precio_ofertado_clp');

        $capacidadHoras = $horasDisponibles * $puestosActivos;

        return [
            'desde' => $inicio,
            'hasta' => $fin,
            'puestos_activos' => $puestosActivos,
            'horas_disponibles' => round($horasDisponibles, 2),
            'horas_agendadas' => round($horasAgendadas, 2),
            'capacidad_horas' => round($capacidadHoras, 2),
            'ocupacion_efectiva' => $capacidadHoras > 0
                ? round($horasAgendadas / $capacidadHoras * 100, 2)
                : 0.0,
            'citas_totales' => $citasTotales,
            'citas_no_show' => $citasNoShow,
            'no_show_rate' => $citasTotales > 0
                ? round($citasNoShow / $citasTotales * 100, 2)
                : 0.0,
            'ingresos_recuperados' => $ingresosRecuperados,
        ];
    }

    /** Horas efectivamente agendadas (citas que ocupan puesto, excluye las que lo liberan). */
    private function horasAgendadas(Carbon $inicio, Carbon $fin): float
    {
        $minutos = Cita::whereBetween('fecha_inicio', [$inicio, $fin])
            ->whereNotIn('estado', Cita::ESTADOS_LIBERAN_PUESTO)
            ->get(['fecha_inicio', 'fecha_fin'])
            ->sum(fn (Cita $cita) => $cita->fecha_inicio->diffInMinutes($cita->fecha_fin));

        return $minutos / 60;
    }

    /**
     * Horas de apertura del salón en el rango.
     *
     * La ventana de cada día se deriva de la envolvente de los horarios laborales
     * activos (menor hora de inicio y mayor hora de fin) del día de la semana.
     */
    private function horasDisponibles(Carbon $inicio, Carbon $fin): float
    {
        $porDiaSemana = [];

        foreach (HorarioLaboral::where('activo', true)->get(['dia_semana', 'hora_inicio', 'hora_fin']) as $horario) {
            $dia = (int) $horario->dia_semana;
            $desde = $this->minutos($horario->hora_inicio);
            $hasta = $this->minutos($horario->hora_fin);

            $porDiaSemana[$dia]['inicio'] = min($porDiaSemana[$dia]['inicio'] ?? $desde, $desde);
            $porDiaSemana[$dia]['fin'] = max($porDiaSemana[$dia]['fin'] ?? $hasta, $hasta);
        }

        $total = 0.0;
        $cursor = $inicio->copy()->startOfDay();
        $ultimo = $fin->copy()->startOfDay();

        while ($cursor->lte($ultimo)) {
            $ventana = $porDiaSemana[$cursor->dayOfWeekIso] ?? null;

            if ($ventana !== null) {
                $total += max(0, $ventana['fin'] - $ventana['inicio']) / 60;
            }

            $cursor->addDay();
        }

        return $total;
    }

    /** Convierte 'HH:MM[:SS]' a minutos desde la medianoche. */
    private function minutos(string $hora): int
    {
        $partes = explode(':', $hora);

        return ((int) $partes[0]) * 60 + ((int) $partes[1]);
    }
}
