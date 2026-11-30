<?php

namespace App\Jobs;

use App\Mail\RestablecerContrasenaMail;
use App\Models\CorreoLog;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class EnviarRestablecimientoContrasena implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(
        public readonly int $correoLogId,
        public readonly int $userId,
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

        $usuario = User::findOrFail($this->userId);
        $intentos = max(1, $this->attempts());

        $correo->update([
            'estado' => $intentos > 1 ? 'REINTENTANDO' : 'PENDIENTE',
            'intentos' => $intentos,
        ]);

        $urlRestablecimiento = URL::temporarySignedRoute(
            'password.reset',
            now()->addHour(),
            ['id' => $usuario->id],
        );

        try {
            Mail::to($correo->destinatario)
                ->send(new RestablecerContrasenaMail($usuario, $urlRestablecimiento));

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
    }
}
