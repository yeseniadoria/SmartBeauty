<?php

namespace App\Jobs;

use App\Mail\RecordatorioCitaMail;
use App\Models\Cita;
use App\Models\CorreoLog;
use App\Models\RegistroIncidente;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class EnviarRecordatorioCita implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(
        public readonly int $correoLogId,
        public readonly int $citaId,
    ) {
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(): void
    {
        $correo = CorreoLog::findOrFail($this->correoLogId);

        if ($correo->estado === 'ENVIADO') {
            return;
        }

        $cita = Cita::with(['cliente.usuario', 'profesional.usuario', 'servicio'])
            ->findOrFail($this->citaId);
        $intentos = max(1, $this->attempts());

        $correo->update([
            'estado' => $intentos > 1 ? 'REINTENTANDO' : 'PENDIENTE',
            'intentos' => $intentos,
        ]);

        $urlConfirmacion = URL::temporarySignedRoute(
            'citas.confirmar',
            $cita->fecha_inicio->copy()->addDay(),
            ['uuid' => $cita->uuid],
        );

        $urlCancelacion = URL::temporarySignedRoute(
            'citas.cancelar.publico',
            $cita->fecha_inicio->copy(),
            ['uuid' => $cita->uuid],
        );

        try {
            Mail::to($correo->destinatario)
                ->send(new RecordatorioCitaMail($cita, $urlConfirmacion, $urlCancelacion));

            $correo->update([
                'estado' => 'ENVIADO',
                'intentos' => $intentos,
                'enviado_en' => now(),
                'error_msg' => null,
            ]);
        } catch (Throwable $exception) {
            $correo->update([
                'estado' => 'REINTENTANDO',
                'intentos' => $intentos,
                'error_msg' => mb_substr($exception->getMessage(), 0, 255),
            ]);

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        report($exception);

        $correo = CorreoLog::find($this->correoLogId);

        if ($correo) {
            $correo->update([
                'estado' => 'FALLIDO',
                'intentos' => max(1, $this->attempts()),
                'error_msg' => mb_substr($exception->getMessage(), 0, 255),
            ]);
        }

        $cita = Cita::find($this->citaId);

        if (! $cita) {
            return;
        }

        try {
            RegistroIncidente::create([
                'tipo' => 'FALLA_CORREO',
                'severidad' => 'Media',
                'descripcion' => 'Falló el envío del recordatorio de la cita '.$cita->id.' tras tres intentos.',
                'entidad_ref_tipo' => 'CITA',
                'entidad_ref_id' => $cita->id,
                'accion_contingencia' => 'La cita sigue confirmada; contactar manualmente a la clienta.',
                'created_at' => now(),
            ]);
        } catch (Throwable $errorRegistro) {
            report($errorRegistro);
        }
    }
}
