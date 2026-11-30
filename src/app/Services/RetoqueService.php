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
            if ($this->registrarCicloSiCorresponde($cita) !== null) {
                $creados++;
            }
        }

        return $creados;
    }

    /**
     * Crea el ciclo de retoque de una cita finalizada si su servicio define un
     * ciclo (RN-15) y todavía no existe. Devuelve el ciclo creado o `null`.
     */
    public function registrarCicloSiCorresponde(Cita $cita): ?CicloRetoque
    {
        if ($cita->estado !== Cita::ESTADO_FINALIZADA) {
            return null;
        }

        $cita->loadMissing('servicio');

        if ($cita->servicio === null || $cita->servicio->ciclo_retoque_dias === null) {
            return null;
        }

        if ($cita->cicloRetoque()->exists()) {
            return null;
        }

        $diasVidaUtil = (int) $cita->servicio->ciclo_retoque_dias;

        return CicloRetoque::create([
            'cliente_id' => $cita->cliente_id,
            'cita_id' => $cita->id,
            'servicio_id' => $cita->servicio_id,
            'fecha_estimada' => $cita->fecha_fin->copy()->addDays($diasVidaUtil)->toDateString(),
            'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO,
        ]);
    }

    /**
     * Marca como `RECORDADO` los ciclos dentro del horizonte cuyo cliente no
     * tenga reserva futura activa (RN-16/RN-17). Devuelve cuántos marcó.
     */
    public function marcarRecordatorios(): int
    {
        $hoy = now()->startOfDay();
        $horizonte = $this->horizonteEnDiasCorridos(
            max(0, (int) Configuracion::obtener('RETOUCH_ALERT_HORIZON_DAYS', 3)),
        );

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

    /**
     * RN-16: el horizonte de alerta se expresa en "días hábiles" sobre el
     * calendario de atención. Como el salón opera `BUSINESS_DAYS_PER_WEEK` días
     * por semana, se traduce a días corridos; cuando opera los 7 días es una
     * identidad (no se excluyen sábados ni domingos).
     */
    private function horizonteEnDiasCorridos(int $diasHabiles): int
    {
        $diasPorSemana = min(7, max(1, (int) Configuracion::obtener('BUSINESS_DAYS_PER_WEEK', 7)));

        return (int) ceil($diasHabiles * 7 / $diasPorSemana);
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
