<?php

namespace App\Services;

use App\Models\CicloRetoque;
use App\Models\Cita;
use App\Models\Configuracion;

/**
 * Proyección determinista de ciclos de retoque y fidelización — RF-06.
 *
 * La fecha estimada de retorno se calcula como `fecha_fin_cita +
 * servicio.ciclo_retoque_dias` (RN-15). El comando diario marca como
 * `RECORDADO` los ciclos cuya `fecha_estimada` cae dentro del horizonte
 * configurable (RN-16) y que no tengan una reserva futura activa (RN-17).
 */
class RetoqueService
{
    /** Crea el ciclo de retoque de las citas finalizadas que aún no lo tienen (RN-15). */
    public function registrarCiclosDeCitasFinalizadas(): int
    {
        $citas = Cita::query()
            ->with('servicio')
            ->where('estado', Cita::ESTADO_FINALIZADA)
            ->whereHas('servicio', fn ($query) => $query->whereNotNull('ciclo_retoque_dias'))
            ->whereDoesntHave('cicloRetoque')
            ->get();

        $creados = 0;

        foreach ($citas as $cita) {
            $diasVidaUtil = (int) $cita->servicio->ciclo_retoque_dias;

            CicloRetoque::create([
                'cliente_id' => $cita->cliente_id,
                'cita_id' => $cita->id,
                'servicio_id' => $cita->servicio_id,
                'fecha_estimada' => $cita->fecha_fin->copy()->addDays($diasVidaUtil)->toDateString(),
                'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO,
            ]);

            $creados++;
        }

        return $creados;
    }

    /**
     * Marca como `RECORDADO` los ciclos dentro del horizonte cuyo cliente no
     * tenga reserva futura activa (RN-16/RN-17). Devuelve cuántos marcó.
     */
    public function marcarRecordatorios(): int
    {
        $hoy = now()->startOfDay();
        $horizonte = max(0, (int) Configuracion::obtener('RETOUCH_ALERT_HORIZON_DAYS', 3));

        $ciclos = CicloRetoque::query()
            ->where('estado', CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO)
            ->whereDate('fecha_estimada', '>=', $hoy->toDateString())
            ->whereDate('fecha_estimada', '<=', $hoy->copy()->addDays($horizonte)->toDateString())
            ->get();

        $marcados = 0;

        foreach ($ciclos as $ciclo) {
            if ($this->tieneReservaFuturaActiva($ciclo)) {
                continue;
            }

            $ciclo->update(['estado' => CicloRetoque::ESTADO_RECORDADO]);
            $marcados++;
        }

        return $marcados;
    }

    /** RN-17: existe una cita futura pendiente o confirmada de esa clienta para ese servicio. */
    private function tieneReservaFuturaActiva(CicloRetoque $ciclo): bool
    {
        return Cita::query()
            ->where('cliente_id', $ciclo->cliente_id)
            ->where('servicio_id', $ciclo->servicio_id)
            ->whereIn('estado', [
                Cita::ESTADO_PENDIENTE_CONFIRMACION,
                Cita::ESTADO_CONFIRMADA,
            ])
            ->where('fecha_inicio', '>', now())
            ->exists();
    }
}
