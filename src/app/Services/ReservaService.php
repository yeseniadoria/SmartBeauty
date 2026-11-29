<?php

namespace App\Services;

use App\Exceptions\SlotNoDisponibleException;
use App\Models\Cita;
use App\Models\CitaAdicional;
use App\Models\Cliente;
use App\Models\Puesto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reserva transaccional de citas — RF-03 / RN-06 · RN-07 · RN-08 · RN-25.
 *
 * Toda la validación de cupo + creación de la cita ocurre dentro de una
 * transacción ACID con bloqueo pesimista (`SELECT … FOR UPDATE`) sobre el
 * conteo de citas del bloque, mitigando la sobreventa (RT-01).
 */
class ReservaService
{
    public function __construct(private readonly AgendaService $agenda)
    {
    }

    /**
     * @param  array{servicio_id: int, profesional_id: int, inicio: string, adicionales?: array<int, int|string>}  $datos
     *
     * @throws SlotNoDisponibleException
     */
    public function reservar(Cliente $cliente, array $datos): Cita
    {
        return DB::transaction(function () use ($cliente, $datos): Cita {
            // Capacidad efectiva del bloque, bloqueada para evitar cambios en la transacción (RN-06).
            $capacidad = Puesto::where('activo', true)->lockForUpdate()->count();

            if ($capacidad === 0) {
                throw new SlotNoDisponibleException('No hay puestos activos configurados.');
            }

            $cotizacion = $this->agenda->cotizar((int) $datos['servicio_id'], $datos['adicionales'] ?? []);
            $servicio = $cotizacion['servicio'];

            if (! $servicio->activo) {
                throw new SlotNoDisponibleException('El servicio seleccionado no está disponible.');
            }

            $inicio = Carbon::parse($datos['inicio']);
            $fin = $inicio->copy()->addMinutes($cotizacion['duracion_min']);

            // Bloqueo pesimista sobre el conteo de citas del bloque (RN-08 · RT-01).
            $ocupacion = DB::table('citas')
                ->where('fecha_inicio', '<', $fin)
                ->where('fecha_fin', '>', $inicio)
                ->whereNotIn('estado', Cita::ESTADOS_LIBERAN_PUESTO)
                ->lockForUpdate()
                ->count();

            if ($ocupacion >= $capacidad) {
                throw new SlotNoDisponibleException('El bloque horario ya está lleno. Prueba otro horario.');
            }

            // No solapamiento por profesional (RN-07).
            $ocupada = Cita::where('profesional_id', (int) $datos['profesional_id'])
                ->where('fecha_inicio', '<', $fin)
                ->where('fecha_fin', '>', $inicio)
                ->whereNotIn('estado', Cita::ESTADOS_LIBERAN_PUESTO)
                ->exists();

            if ($ocupada) {
                throw new SlotNoDisponibleException('La especialista ya tiene una cita en ese bloque.');
            }

            $cita = Cita::create([
                'uuid' => (string) Str::uuid(),
                'cliente_id' => $cliente->id,
                'profesional_id' => (int) $datos['profesional_id'],
                'servicio_id' => $servicio->id,
                'puesto_id' => $this->puestoLibre($inicio, $fin)?->id,
                'precio_total_clp' => $cotizacion['precio_clp'],
                'fecha_inicio' => $inicio,
                'fecha_fin' => $fin,
                'estado' => Cita::ESTADO_PENDIENTE_CONFIRMACION,
            ]);

            // Congelamiento del precio de cada adicional (RN-25).
            foreach ($cotizacion['adicionales'] as $adicional) {
                CitaAdicional::create([
                    'cita_id' => $cita->id,
                    'adicional_id' => $adicional->adicional_id,
                    'precio_clp' => (int) $adicional->precio_clp,
                    'duracion_min' => (int) $adicional->duracion_min,
                ]);
            }

            return $cita;
        });
    }

    /** Primer puesto activo que no esté ocupado en el bloque. */
    private function puestoLibre(Carbon $inicio, Carbon $fin): ?Puesto
    {
        $ocupados = Cita::where('fecha_inicio', '<', $fin)
            ->where('fecha_fin', '>', $inicio)
            ->whereNotIn('estado', Cita::ESTADOS_LIBERAN_PUESTO)
            ->whereNotNull('puesto_id')
            ->pluck('puesto_id')
            ->all();

        return Puesto::where('activo', true)
            ->whereNotIn('id', $ocupados)
            ->orderBy('id')
            ->first();
    }
}
