<?php

namespace App\Services;

use App\Jobs\EnviarRecordatorioCita;
use App\Models\Cita;
use App\Models\CorreoLog;
use App\Models\RegistroIncidente;
use Throwable;

/**
 * Recordatorio transaccional 24 h antes de la cita — RF-07 · RN-18/RN-19/RN-20.
 *
 * El comando diario busca las citas confirmadas que comienzan dentro de las
 * próximas 24 h, registra el envío en `correo_log` (tipo `RECORDATORIO_24H`)
 * y despacha el job que arma el correo con enlaces firmados para confirmar o
 * cancelar con un solo clic. Es idempotente: una cita no recibe dos recordatorios.
 */
class RecordatorioService
{
    /** Programa el recordatorio de todas las citas confirmadas dentro de 24 h. */
    public function programar(): int
    {
        $ahora = now();
        $limite = $ahora->copy()->addDay();

        $citas = Cita::with('cliente.usuario')
            ->where('estado', Cita::ESTADO_CONFIRMADA)
            ->where('fecha_inicio', '>', $ahora)
            ->where('fecha_inicio', '<=', $limite)
            ->get();

        $programados = 0;

        foreach ($citas as $cita) {
            if ($this->yaNotificada($cita)) {
                continue;
            }

            if ($this->programarRecordatorio($cita)) {
                $programados++;
            }
        }

        return $programados;
    }

    /** ¿Ya se registró un recordatorio para esta cita? (idempotencia) */
    private function yaNotificada(Cita $cita): bool
    {
        return CorreoLog::query()
            ->where('tipo', 'RECORDATORIO_24H')
            ->where('origen_tipo', 'CITA')
            ->where('origen_id', $cita->id)
            ->exists();
    }

    private function programarRecordatorio(Cita $cita): bool
    {
        $destinatario = $cita->cliente?->usuario?->email;
        $correo = null;

        try {
            if (! $destinatario) {
                throw new \RuntimeException('La cita no tiene un correo destinatario.');
            }

            $correo = CorreoLog::create([
                'uuid_firma' => $cita->uuid,
                'tipo' => 'RECORDATORIO_24H',
                'destinatario' => $destinatario,
                'origen_tipo' => 'CITA',
                'origen_id' => $cita->id,
                'estado' => 'PENDIENTE',
                'intentos' => 0,
            ]);

            EnviarRecordatorioCita::dispatch($correo->id, $cita->id);

            return true;
        } catch (Throwable $exception) {
            report($exception);

            try {
                $correo?->update([
                    'estado' => 'FALLIDO',
                    'error_msg' => mb_substr($exception->getMessage(), 0, 255),
                ]);

                RegistroIncidente::create([
                    'tipo' => 'FALLA_CORREO',
                    'severidad' => 'Media',
                    'descripcion' => 'No se pudo programar el recordatorio de la cita '.$cita->id.'.',
                    'entidad_ref_tipo' => 'CITA',
                    'entidad_ref_id' => $cita->id,
                    'accion_contingencia' => 'La cita sigue confirmada; contactar manualmente a la clienta.',
                    'created_at' => now(),
                ]);
            } catch (Throwable $errorRegistro) {
                report($errorRegistro);
            }

            return false;
        }
    }
}
