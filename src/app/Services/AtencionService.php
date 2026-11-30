<?php

namespace App\Services;

use App\Exceptions\TransicionCitaInvalidaException;
use App\Models\Cita;
use App\Models\RegistroIncidente;
use Illuminate\Support\Facades\DB;

/**
 * Máquina de estados de la cita — RF-03/RF-04 (SPECS §7).
 *
 * Transiciones operadas por la profesional desde su agenda:
 *   CONFIRMADA            --iniciar-->   EN_ATENCION
 *   EN_ATENCION           --finalizar--> FINALIZADA  (genera ciclo de retoque, RF-06)
 *   PENDIENTE_CONFIRMACION|CONFIRMADA --no-show--> NO_SHOW (registra incidente, RF-08)
 */
class AtencionService
{
    public function __construct(private readonly RetoqueService $retoque)
    {
    }

    /** CONFIRMADA → EN_ATENCION. */
    public function iniciar(Cita $cita): Cita
    {
        return DB::transaction(function () use ($cita): Cita {
            $cita = $this->recargarBloqueada($cita);

            if ($cita->estado !== Cita::ESTADO_CONFIRMADA) {
                throw new TransicionCitaInvalidaException('Solo se puede iniciar la atención de una cita confirmada.');
            }

            $cita->estado = Cita::ESTADO_EN_ATENCION;
            $cita->save();

            return $cita;
        });
    }

    /** EN_ATENCION → FINALIZADA. Proyecta el ciclo de retoque del servicio (RN-15). */
    public function finalizar(Cita $cita): Cita
    {
        return DB::transaction(function () use ($cita): Cita {
            $cita = $this->recargarBloqueada($cita);

            if ($cita->estado !== Cita::ESTADO_EN_ATENCION) {
                throw new TransicionCitaInvalidaException('Solo se puede finalizar una cita que está en atención.');
            }

            $cita->estado = Cita::ESTADO_FINALIZADA;
            $cita->save();

            $this->retoque->registrarCicloSiCorresponde($cita);

            return $cita;
        });
    }

    /** PENDIENTE_CONFIRMACION|CONFIRMADA → NO_SHOW. Registra el incidente (RF-08). */
    public function registrarNoShow(Cita $cita, ?int $usuarioId): Cita
    {
        return DB::transaction(function () use ($cita, $usuarioId): Cita {
            $cita = $this->recargarBloqueada($cita);

            if (! in_array($cita->estado, [
                Cita::ESTADO_PENDIENTE_CONFIRMACION,
                Cita::ESTADO_CONFIRMADA,
            ], true)) {
                throw new TransicionCitaInvalidaException('Solo se puede registrar la inasistencia de una cita activa.');
            }

            $cita->estado = Cita::ESTADO_NO_SHOW;
            $cita->save();

            RegistroIncidente::create([
                'tipo' => 'INASISTENCIA',
                'severidad' => 'Media',
                'descripcion' => sprintf('Inasistencia (no-show) de la cita %s.', $cita->uuid),
                'entidad_ref_tipo' => 'CITA',
                'entidad_ref_id' => $cita->id,
                'accion_contingencia' => 'Registrar para seguimiento administrativo; la clienta no se presentó ni avisó.',
                'usuario_id' => $usuarioId,
                'created_at' => now(),
            ]);

            return $cita;
        });
    }

    /** Recarga la cita con bloqueo pesimista dentro de la transacción (RN-08). */
    private function recargarBloqueada(Cita $cita): Cita
    {
        return Cita::query()
            ->whereKey($cita->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }
}
