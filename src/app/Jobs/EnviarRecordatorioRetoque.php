<?php

namespace App\Jobs;

use App\Mail\RecordatorioRetoqueMail;
use App\Models\Cita;
use App\Models\CicloRetoque;
use App\Models\CorreoLog;
use App\Models\RegistroIncidente;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EnviarRecordatorioRetoque implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(
        public readonly int $correoLogId,
        public readonly int $cicloRetoqueId,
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

        $ciclo = CicloRetoque::with(['cliente.usuario', 'servicio'])
            ->findOrFail($this->cicloRetoqueId);

        if ($ciclo->estado !== CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO) {
            $correo->update([
                'estado' => 'FALLIDO',
                'error_msg' => 'El ciclo ya no está pendiente de recordatorio.',
            ]);

            return;
        }

        $yaTieneReserva = Cita::query()
            ->where('cliente_id', $ciclo->cliente_id)
            ->where('servicio_id', $ciclo->servicio_id)
            ->whereIn('estado', [
                Cita::ESTADO_PENDIENTE_CONFIRMACION,
                Cita::ESTADO_CONFIRMADA,
            ])
            ->where('fecha_inicio', '>', now())
            ->exists();

        if ($yaTieneReserva) {
            $correo->update([
                'estado' => 'FALLIDO',
                'error_msg' => 'La clienta ya tiene una reserva futura para este servicio.',
            ]);

            return;
        }

        $intentos = max(1, $this->attempts());
        $correo->update([
            'estado' => $intentos > 1 ? 'REINTENTANDO' : 'PENDIENTE',
            'intentos' => $intentos,
        ]);

        try {
            Mail::to($correo->destinatario)
                ->send(new RecordatorioRetoqueMail($ciclo));

            $correo->update([
                'estado' => 'ENVIADO',
                'intentos' => $intentos,
                'enviado_en' => now(),
                'error_msg' => null,
            ]);

            $ciclo->update(['estado' => CicloRetoque::ESTADO_RECORDADO]);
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

        $ciclo = CicloRetoque::find($this->cicloRetoqueId);

        if (! $ciclo) {
            return;
        }

        try {
            RegistroIncidente::create([
                'tipo' => 'FALLA_CORREO',
                'severidad' => 'Media',
                'descripcion' => 'Falló el envío del recordatorio de retoque '.$ciclo->id.' tras tres intentos.',
                'entidad_ref_tipo' => 'CICLO_RETOQUE',
                'entidad_ref_id' => $ciclo->id,
                'accion_contingencia' => 'Contactar manualmente a la clienta para sugerir que agende su retoque.',
                'created_at' => now(),
            ]);
        } catch (Throwable $errorRegistro) {
            report($errorRegistro);
        }
    }
}
