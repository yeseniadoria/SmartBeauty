<?php

namespace App\Services;

use App\Exceptions\CitaNoCancelableException;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\RegistroIncidente;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cancelación transaccional y clasificación temporal de citas — RF-04.
 */
class CancelacionService
{
    public function __construct(private readonly ListaEsperaService $listaEspera)
    {
    }

    /**
     * Cancela una cita aplicando la clasificación temporal (RN-07) y ofertando
     * el cupo liberado a la lista de espera (RF-05). `$actor` registra quién
     * ejecuta la acción cuando no es la propia clienta (p. ej. la administración).
     *
     * `$estadosCancelables` acota los estados admitidos: la clienta solo puede
     * cancelar citas pendientes o confirmadas, mientras que la administración
     * puede cancelar cualquier cita aún no ocurrida (pendiente, confirmada o en
     * atención). En todos los casos la cita debe tener hora futura: nunca se
     * cancelan citas vencidas.
     *
     * @param  list<string>  $estadosCancelables
     */
    public function cancelar(
        string $uuid,
        Cliente $cliente,
        ?string $motivo = null,
        ?User $actor = null,
        array $estadosCancelables = [Cita::ESTADO_PENDIENTE_CONFIRMACION, Cita::ESTADO_CONFIRMADA],
    ): Cita {
        $cita = DB::transaction(function () use ($uuid, $cliente, $motivo, $actor, $estadosCancelables): Cita {
            $cita = Cita::query()
                ->where('uuid', $uuid)
                ->where('cliente_id', $cliente->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($cita->estado, $estadosCancelables, true)) {
                throw new CitaNoCancelableException('Esta cita ya no se encuentra en un estado cancelable.');
            }

            $canceladaEn = now();
            $segundosAntelacion = $cita->fecha_inicio->getTimestamp() - $canceladaEn->getTimestamp();

            if ($segundosAntelacion <= 0) {
                throw new CitaNoCancelableException('No se puede cancelar una cita cuya hora de inicio ya pasó.');
            }

            $umbralHoras = max(
                0,
                (int) Configuracion::obtener('CANCELLATION_LATE_THRESHOLD_HOURS', 2),
            );
            $esATiempo = $segundosAntelacion >= ($umbralHoras * 60 * 60);

            $cita->estado = $esATiempo
                ? Cita::ESTADO_CANCELADA_A_TIEMPO
                : Cita::ESTADO_CANCELACION_TARDIA;
            $cita->cancelada_en = $canceladaEn;
            $cita->motivo_cancel = $motivo !== null && trim($motivo) !== ''
                ? trim($motivo)
                : null;
            $cita->save();

            if (! $esATiempo) {
                $minutosAntelacion = intdiv($segundosAntelacion, 60);

                RegistroIncidente::create([
                    'tipo' => 'CANCELACION_TARDIA',
                    'severidad' => 'Media',
                    'descripcion' => sprintf(
                        'Cancelación tardía de cita %s con %d minutos de anticipación.',
                        $cita->uuid,
                        $minutosAntelacion,
                    ),
                    'entidad_ref_tipo' => 'CITA',
                    'entidad_ref_id' => $cita->id,
                    'accion_contingencia' => 'Registrar para seguimiento administrativo; el cupo queda liberado.',
                    'usuario_id' => $actor?->id ?? $cliente->usuario_id,
                    'created_at' => $canceladaEn,
                ]);
            }

            return $cita;
        });

        // RF-05: el cupo liberado se oferta a la lista de espera una vez confirmada
        // la cancelación (fuera de la transacción para no despachar correos antes del commit).
        $this->listaEspera->ofertarCupo($cita->refresh());

        return $cita;
    }
}
