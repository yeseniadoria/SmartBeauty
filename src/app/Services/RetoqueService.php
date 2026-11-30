<?php

namespace App\Services;

use App\Jobs\EnviarRecordatorioRetoque;
use App\Models\Cita;
use App\Models\CicloRetoque;
use App\Models\Configuracion;
use App\Models\CorreoLog;
use App\Models\RegistroIncidente;
use Illuminate\Support\Str;
use Throwable;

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
     * Programa un correo para ciclos dentro del horizonte cuyo cliente no tenga
     * reserva futura activa (RN-16/RN-17). El job marcará el ciclo como
     * `RECORDADO` solo después de enviar el correo.
     */
    public function programarRecordatorios(): int
    {
        $hoy = now()->startOfDay();
        $horizonte = $this->horizonteEnDiasCorridos(
            max(0, (int) Configuracion::obtener('RETOUCH_ALERT_HORIZON_DAYS', 3)),
        );

        $ciclos = CicloRetoque::query()
            ->with('cliente.usuario')
            ->where('estado', CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO)
            ->whereDate('fecha_estimada', '>=', $hoy->toDateString())
            ->whereDate('fecha_estimada', '<=', $hoy->copy()->addDays($horizonte)->toDateString())
            ->get();

        $programados = 0;

        foreach ($ciclos as $ciclo) {
            if (
                $this->tieneReservaFuturaActiva($ciclo)
                || $this->yaProgramado($ciclo)
            ) {
                continue;
            }

            $destinatario = $ciclo->cliente?->usuario?->email;

            if (! $destinatario) {
                $this->registrarFalla($ciclo, 'El ciclo de retoque no tiene un correo destinatario.');

                continue;
            }

            $correo = null;

            try {
                $correo = CorreoLog::create([
                    'uuid_firma' => (string) Str::uuid(),
                    'tipo' => 'RETOQUE',
                    'destinatario' => $destinatario,
                    'origen_tipo' => 'CICLO_RETOQUE',
                    'origen_id' => $ciclo->id,
                    'estado' => 'PENDIENTE',
                    'intentos' => 0,
                ]);

                EnviarRecordatorioRetoque::dispatch($correo->id, $ciclo->id);
                $programados++;
            } catch (Throwable $exception) {
                report($exception);

                $correo?->update([
                    'estado' => 'FALLIDO',
                    'error_msg' => mb_substr($exception->getMessage(), 0, 255),
                ]);

                $this->registrarFalla($ciclo, $exception->getMessage());
            }
        }

        return $programados;
    }

    private function yaProgramado(CicloRetoque $ciclo): bool
    {
        return CorreoLog::query()
            ->where('tipo', 'RETOQUE')
            ->where('origen_tipo', 'CICLO_RETOQUE')
            ->where('origen_id', $ciclo->id)
            ->whereIn('estado', ['PENDIENTE', 'REINTENTANDO', 'ENVIADO'])
            ->exists();
    }

    private function registrarFalla(CicloRetoque $ciclo, string $detalle): void
    {
        try {
            RegistroIncidente::create([
                'tipo' => 'FALLA_CORREO',
                'severidad' => 'Media',
                'descripcion' => mb_substr(
                    'No se pudo programar el recordatorio de retoque '.$ciclo->id.': '.$detalle,
                    0,
                    500,
                ),
                'entidad_ref_tipo' => 'CICLO_RETOQUE',
                'entidad_ref_id' => $ciclo->id,
                'accion_contingencia' => 'Contactar manualmente a la clienta para sugerir que agende su retoque.',
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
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
