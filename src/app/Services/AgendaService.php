<?php

namespace App\Services;

use App\Models\AdicionalServicio;
use App\Models\Cita;
use App\Models\Configuracion;
use App\Models\ExcepcionCalendario;
use App\Models\HorarioLaboral;
use App\Models\Profesional;
use App\Models\Puesto;
use App\Models\Servicio;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Motor de disponibilidad del salón — RF-03.
 *
 * Calcula la capacidad efectiva del bloque (RN-06), respeta la granularidad
 * de slots (RN-09), las excepciones de calendario (RN-22) y cotiza la duración
 * y el precio del servicio junto con sus adicionales (RN-24/RN-25).
 */
class AgendaService
{
    /** Granularidad de slots en minutos (RN-09). */
    public function granularidad(): int
    {
        return max(5, (int) Configuracion::obtener('SLOT_GRANULARITY_MIN', 15));
    }

    /** Capacidad efectiva del bloque = cantidad de profesionales activos con puesto asignado (RN-06). */
    public function capacidadEfectiva(): int
    {
        return Profesional::where('activo', true)
            ->whereNotNull('puesto_id')
            ->count();
    }

    /**
     * Cotiza un servicio con sus adicionales (RN-24).
     *
     * Un adicional solo aplica si existe fila activa en `adicionales_servicio`
     * para el par (adicional, servicio); de lo contrario se ignora.
     *
     * @param  array<int, int|string>  $adicionalIds
     * @return array{servicio: Servicio, duracion_min: int, precio_clp: int, adicionales: Collection<int, AdicionalServicio>}
     */
    public function cotizar(int $servicioId, array $adicionalIds = []): array
    {
        $servicio = Servicio::findOrFail($servicioId);

        $adicionales = collect();

        if (! empty($adicionalIds)) {
            $adicionales = AdicionalServicio::with('adicional')
                ->where('servicio_id', $servicio->id)
                ->whereIn('adicional_id', $adicionalIds)
                ->where('activo', true)
                ->get()
                ->filter(fn (AdicionalServicio $fila) => $fila->adicional && $fila->adicional->activo)
                ->values();
        }

        return [
            'servicio' => $servicio,
            'duracion_min' => (int) $servicio->duracion_min + (int) $adicionales->sum('duracion_min'),
            'precio_clp' => (int) $servicio->precio_clp + (int) $adicionales->sum('precio_clp'),
            'adicionales' => $adicionales,
        ];
    }

    /**
     * Slots libres de un día para un servicio y sus adicionales.
     *
     * @param  array<int, int|string>  $adicionalIds
     * @return array<int, array{inicio: string, hora: string, profesional_id: int, profesional: string, color: ?string}>
     */
    public function disponibilidad(int $servicioId, CarbonInterface $fecha, array $adicionalIds = []): array
    {
        $capacidad = $this->capacidadEfectiva();

        if ($capacidad === 0) {
            return [];
        }

        $duracion = $this->cotizar($servicioId, $adicionalIds)['duracion_min'];
        $granularidad = $this->granularidad();

        $dia = Carbon::parse($fecha)->startOfDay();
        $diaSemana = (int) $dia->dayOfWeekIso; // 1 = lunes … 7 = domingo

        $excepciones = $this->excepcionesDelDia($dia);

        // Cierre global: todo el día queda no disponible (RN-22).
        if ($excepciones->contains(fn (ExcepcionCalendario $e) => $e->tipo === 'CIERRE' && $e->profesional_id === null)) {
            return [];
        }

        $citasDia = Cita::whereDate('fecha_inicio', $dia)
            ->whereNotIn('estado', Cita::ESTADOS_LIBERAN_PUESTO)
            ->get();

        $ahora = now();
        $slots = [];

        $profesionales = Profesional::with('horarios')
            ->where('activo', true)
            ->get();

        foreach ($profesionales as $profesional) {
            foreach ($this->ventanasDelDia($profesional->id, $dia, $diaSemana, $profesional->horarios, $excepciones) as [$inicioVentana, $finVentana]) {
                $cursor = $inicioVentana->copy();

                while ($cursor->copy()->addMinutes($duracion)->lte($finVentana)) {
                    $inicio = $cursor->copy();
                    $fin = $inicio->copy()->addMinutes($duracion);

                    $disponible = $inicio->gte($ahora)
                        && ! $this->profesionalOcupada($citasDia, $profesional->id, $inicio, $fin)
                        && $this->ocupacionBloque($citasDia, $inicio, $fin) < $capacidad;

                    if ($disponible) {
                        $slots[] = [
                            'inicio' => $inicio->toDateTimeString(),
                            'hora' => $inicio->format('H:i'),
                            'profesional_id' => $profesional->id,
                            'profesional' => $profesional->usuario?->nombre ?? 'Especialista',
                            'color' => $profesional->color_agenda,
                        ];
                    }

                    $cursor->addMinutes($granularidad);
                }
            }
        }

        usort($slots, fn (array $a, array $b) => strcmp($a['inicio'], $b['inicio']));

        return $slots;
    }

    /**
     * Excepciones de calendario vigentes para un día (RN-22).
     *
     * @return Collection<int, ExcepcionCalendario>
     */
    private function excepcionesDelDia(Carbon $dia): Collection
    {
        return ExcepcionCalendario::where('activo', true)
            ->whereDate('fecha_desde', '<=', $dia)
            ->whereDate('fecha_hasta', '>=', $dia)
            ->get();
    }

    /**
     * Ventanas laborables de un profesional para un día, aplicando excepciones.
     *
     * Los límites horarios se anclan al día consultado (`$dia`) para que la
     * disponibilidad corresponda a la fecha solicitada.
     *
     * @param  Collection<int, HorarioLaboral>  $horarios
     * @param  Collection<int, ExcepcionCalendario>  $excepciones
     * @return array<int, array{0: Carbon, 1: Carbon}>
     */
    private function ventanasDelDia(int $profesionalId, Carbon $dia, int $diaSemana, Collection $horarios, Collection $excepciones): array
    {
        $ventanas = $horarios
            ->where('dia_semana', $diaSemana)
            ->where('activo', true)
            ->map(fn ($h) => [
                $dia->copy()->setTimeFromTimeString($h->hora_inicio),
                $dia->copy()->setTimeFromTimeString($h->hora_fin),
            ])
            ->values()
            ->all();

        foreach ($excepciones as $excepcion) {
            if ($excepcion->profesional_id !== null && $excepcion->profesional_id !== $profesionalId) {
                continue;
            }

            if ($excepcion->tipo === 'CIERRE') {
                if ($excepcion->hora_inicio === null || $excepcion->hora_fin === null) {
                    $ventanas = [];
                } else {
                    $ventanas = $this->restarRango(
                        $ventanas,
                        $dia->copy()->setTimeFromTimeString($excepcion->hora_inicio),
                        $dia->copy()->setTimeFromTimeString($excepcion->hora_fin),
                    );
                }
            } elseif ($excepcion->hora_inicio !== null && $excepcion->hora_fin !== null) {
                // APERTURA_EXTRA / HORARIO_ESPECIAL: amplía la disponibilidad.
                $ventanas[] = [
                    $dia->copy()->setTimeFromTimeString($excepcion->hora_inicio),
                    $dia->copy()->setTimeFromTimeString($excepcion->hora_fin),
                ];
            }
        }

        return $ventanas;
    }

    /**
     * Resta un rango horario a una lista de ventanas.
     *
     * @param  array<int, array{0: Carbon, 1: Carbon}>  $ventanas
     * @return array<int, array{0: Carbon, 1: Carbon}>
     */
    private function restarRango(array $ventanas, Carbon $desde, Carbon $hasta): array
    {
        $resultado = [];

        foreach ($ventanas as [$inicio, $fin]) {
            if ($hasta->lte($inicio) || $desde->gte($fin)) {
                $resultado[] = [$inicio, $fin];

                continue;
            }

            if ($desde->gt($inicio)) {
                $resultado[] = [$inicio, $desde->copy()];
            }

            if ($hasta->lt($fin)) {
                $resultado[] = [$hasta->copy(), $fin];
            }
        }

        return $resultado;
    }

    /**
     * ¿La profesional ya tiene una cita que solapa el bloque? (RN-07).
     *
     * @param  Collection<int, Cita>  $citas
     */
    private function profesionalOcupada(Collection $citas, int $profesionalId, Carbon $inicio, Carbon $fin): bool
    {
        return $citas->contains(fn (Cita $c) => $c->profesional_id === $profesionalId
            && $c->fecha_inicio->lt($fin)
            && $c->fecha_fin->gt($inicio));
    }

    /**
     * Cantidad de citas que ocupan simultáneamente el bloque (RN-06).
     *
     * @param  Collection<int, Cita>  $citas
     */
    private function ocupacionBloque(Collection $citas, Carbon $inicio, Carbon $fin): int
    {
        return $citas->filter(fn (Cita $c) => $c->fecha_inicio->lt($fin) && $c->fecha_fin->gt($inicio))->count();
    }
}
