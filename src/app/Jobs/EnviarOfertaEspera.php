<?php

namespace App\Jobs;

use App\Mail\OfertaEsperaMail;
use App\Models\CorreoLog;
use App\Models\OfertaEspera;
use App\Models\RegistroIncidente;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class EnviarOfertaEspera implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(
        public readonly int $correoLogId,
        public readonly int $ofertaId,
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

        $oferta = OfertaEspera::with([
            'listaEspera.cliente.usuario',
            'cita.servicio',
            'cita.profesional.usuario',
        ])->findOrFail($this->ofertaId);

        $intentos = max(1, $this->attempts());

        $correo->update([
            'estado' => $intentos > 1 ? 'REINTENTANDO' : 'PENDIENTE',
            'intentos' => $intentos,
        ]);

        $expiracion = $oferta->expira_en->isFuture()
            ? $oferta->expira_en
            : now()->addMinutes(15);

        $urlAceptar = URL::temporarySignedRoute(
            'ofertas.aceptar',
            $expiracion,
            ['uuid' => $oferta->uuid_firma],
        );

        try {
            Mail::to($correo->destinatario)
                ->send(new OfertaEsperaMail($oferta, $urlAceptar));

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

        $oferta = OfertaEspera::find($this->ofertaId);

        if (! $oferta) {
            return;
        }

        try {
            RegistroIncidente::create([
                'tipo' => 'FALLA_CORREO',
                'severidad' => 'Alta',
                'descripcion' => 'Falló el envío del correo de oferta de lista de espera '.$oferta->id.' tras tres intentos.',
                'entidad_ref_tipo' => 'OFERTA_ESPERA',
                'entidad_ref_id' => $oferta->id,
                'accion_contingencia' => 'La oferta se conservó vigente hasta su vencimiento; contactar manualmente a la clienta.',
                'created_at' => now(),
            ]);
        } catch (Throwable $errorRegistro) {
            report($errorRegistro);
        }
    }
}
