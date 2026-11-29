<?php

namespace App\Services;

use App\Jobs\EnviarConfirmacionCita;
use App\Models\Cita;
use App\Models\CorreoLog;
use App\Models\RegistroIncidente;
use Throwable;

class ProgramarConfirmacionCitaService
{
    public function programar(Cita $cita): bool
    {
        $cita->loadMissing('cliente.usuario');

        if (
            $cita->estado !== Cita::ESTADO_PENDIENTE_CONFIRMACION
            || ! $cita->fecha_inicio->isFuture()
        ) {
            return false;
        }

        $destinatario = $cita->cliente?->usuario?->email;
        $correo = null;

        try {
            if (! $destinatario) {
                throw new \RuntimeException('La reserva no tiene un correo destinatario.');
            }

            $correo = CorreoLog::create([
                'uuid_firma' => $cita->uuid,
                'tipo' => 'CONFIRMACION',
                'destinatario' => $destinatario,
                'origen_tipo' => 'CITA',
                'origen_id' => $cita->id,
                'estado' => 'PENDIENTE',
                'intentos' => 0,
            ]);

            EnviarConfirmacionCita::dispatch($correo->id, $cita->id);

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
                    'severidad' => 'Alta',
                    'descripcion' => 'No se pudo programar el correo de confirmación de la cita '.$cita->id.'.',
                    'entidad_ref_tipo' => 'CITA',
                    'entidad_ref_id' => $cita->id,
                    'accion_contingencia' => 'La reserva se conservó pendiente; contactar manualmente a la clienta.',
                    'created_at' => now(),
                ]);
            } catch (Throwable $errorRegistro) {
                report($errorRegistro);
            }

            return false;
        }
    }
}
