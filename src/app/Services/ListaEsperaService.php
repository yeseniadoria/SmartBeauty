<?php

namespace App\Services;

use App\Exceptions\OfertaNoDisponibleException;
use App\Jobs\EnviarOfertaEspera;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\CorreoLog;
use App\Models\ListaEspera;
use App\Models\OfertaEspera;
use App\Models\RegistroIncidente;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reasignación reactiva a la lista de espera con caducidad — RF-05.
 *
 * FIFO por (fecha_objetivo, servicio_id, orden) (RN-12); la oferta dura
 * `WAITLIST_OFFER_MINUTES` (RN-13) y solo se emite si el cupo dista al menos
 * `WAITLIST_MIN_LEAD_MINUTES` de "ahora" (RN-23). Al agotarse la cola se
 * permite reofertar al primero (RN-14).
 */
class ListaEsperaService
{
    /** Inscribe a una clienta al final de la cola de un día y servicio. */
    public function inscribir(Cliente $cliente, int $servicioId, Carbon $fechaObjetivo): ListaEspera
    {
        $fecha = $fechaObjetivo->copy()->startOfDay();

        return DB::transaction(function () use ($cliente, $servicioId, $fecha): ListaEspera {
            $existente = ListaEspera::query()
                ->where('cliente_id', $cliente->id)
                ->where('servicio_id', $servicioId)
                ->whereDate('fecha_objetivo', $fecha)
                ->whereIn('estado', [ListaEspera::ESTADO_EN_COLA, ListaEspera::ESTADO_OFERTADO])
                ->first();

            if ($existente) {
                return $existente;
            }

            $orden = ((int) ListaEspera::query()
                ->where('servicio_id', $servicioId)
                ->whereDate('fecha_objetivo', $fecha)
                ->max('orden')) + 1;

            return ListaEspera::create([
                'cliente_id' => $cliente->id,
                'servicio_id' => $servicioId,
                'fecha_objetivo' => $fecha->toDateString(),
                'estado' => ListaEspera::ESTADO_EN_COLA,
                'orden' => $orden,
            ]);
        });
    }

    /**
     * Ofrece un cupo liberado a la primera clienta de la cola (RF-05).
     *
     * Devuelve la oferta emitida o `null` si no procede (sin cola, cupo bajo
     * el umbral de antelación o ya existe una oferta vigente para el cupo).
     */
    public function ofertarCupo(Cita $citaLiberada): ?OfertaEspera
    {
        $ahora = now();
        $fecha = $citaLiberada->fecha_inicio->copy()->startOfDay();

        // RN-23: el cupo solo se oferta con antelación suficiente.
        $minutosAntelacion = max(0, (int) Configuracion::obtener('WAITLIST_MIN_LEAD_MINUTES', 30));

        if ($citaLiberada->fecha_inicio->lt($ahora->copy()->addMinutes($minutosAntelacion))) {
            $this->registrarCupoNoReasignable($citaLiberada, $ahora);

            return null;
        }

        $vigente = OfertaEspera::query()
            ->where('cita_liberada_id', $citaLiberada->id)
            ->where('estado', OfertaEspera::ESTADO_ENVIADA)
            ->where('expira_en', '>', $ahora)
            ->first();

        if ($vigente) {
            return $vigente;
        }

        $lista = $this->siguienteEnCola((int) $citaLiberada->servicio_id, $fecha);

        if (! $lista) {
            return null;
        }

        return $this->emitirOferta($lista, $citaLiberada, $ahora);
    }

    /** Acepta una oferta vigente y reasigna el cupo a la clienta ofertada. */
    public function aceptar(OfertaEspera $oferta): Cita
    {
        return DB::transaction(function () use ($oferta): Cita {
            $oferta = OfertaEspera::query()->whereKey($oferta->id)->lockForUpdate()->firstOrFail();

            if ($oferta->estado !== OfertaEspera::ESTADO_ENVIADA || $oferta->expira_en->isPast()) {
                throw new OfertaNoDisponibleException('La oferta ya venció o fue resuelta.');
            }

            $cita = Cita::query()->whereKey($oferta->cita_liberada_id)->lockForUpdate()->firstOrFail();

            if (! in_array($cita->estado, Cita::ESTADOS_LIBERAN_PUESTO, true)) {
                throw new OfertaNoDisponibleException('El cupo ofrecido ya no está disponible.');
            }

            $lista = $oferta->listaEspera()->firstOrFail();

            $cita->cliente_id = $lista->cliente_id;
            $cita->estado = Cita::ESTADO_CONFIRMADA;
            $cita->precio_total_clp = (int) $oferta->precio_ofertado_clp;
            $cita->cancelada_en = null;
            $cita->motivo_cancel = null;
            $cita->save();

            $oferta->update([
                'estado' => OfertaEspera::ESTADO_ACEPTADA,
                'resuelta_en' => now(),
            ]);

            $lista->update([
                'estado' => ListaEspera::ESTADO_CONFIRMADO,
                'oferta_expira_en' => null,
            ]);

            return $cita;
        });
    }

    /** Rechaza una oferta y pasa el cupo a la siguiente clienta de la cola. */
    public function rechazar(OfertaEspera $oferta): void
    {
        $cita = DB::transaction(function () use ($oferta): ?Cita {
            $oferta = OfertaEspera::query()->whereKey($oferta->id)->lockForUpdate()->firstOrFail();

            if ($oferta->estado !== OfertaEspera::ESTADO_ENVIADA) {
                throw new OfertaNoDisponibleException('La oferta ya fue resuelta.');
            }

            $oferta->update([
                'estado' => OfertaEspera::ESTADO_RECHAZADA,
                'resuelta_en' => now(),
            ]);

            $oferta->listaEspera?->update([
                'estado' => ListaEspera::ESTADO_RETIRADO,
                'oferta_expira_en' => null,
            ]);

            return $oferta->cita;
        });

        if ($cita) {
            $this->ofertarCupo($cita->fresh());
        }
    }

    /** Expira las ofertas vencidas y reoferta el cupo (RN-14). Devuelve cuántas resolvió. */
    public function expirarOfertasVencidas(): int
    {
        $vencidas = OfertaEspera::query()
            ->where('estado', OfertaEspera::ESTADO_ENVIADA)
            ->where('expira_en', '<=', now())
            ->get();

        $procesadas = 0;

        foreach ($vencidas as $oferta) {
            $cita = DB::transaction(function () use ($oferta): ?Cita {
                $oferta = OfertaEspera::query()->whereKey($oferta->id)->lockForUpdate()->first();

                if (! $oferta || $oferta->estado !== OfertaEspera::ESTADO_ENVIADA) {
                    return null;
                }

                $oferta->update([
                    'estado' => OfertaEspera::ESTADO_EXPIRADA,
                    'resuelta_en' => now(),
                ]);

                $oferta->listaEspera?->update([
                    'estado' => ListaEspera::ESTADO_EXPIRADO,
                    'oferta_expira_en' => null,
                ]);

                return $oferta->cita;
            });

            if (! $cita) {
                continue;
            }

            $procesadas++;

            if (! $this->ofertarCupo($cita->fresh())) {
                $this->reeofertarAlPrimero($cita->fresh());
            }
        }

        return $procesadas;
    }

    /** Primera inscripción EN_COLA de un día y servicio (RN-12). */
    private function siguienteEnCola(int $servicioId, Carbon $fecha): ?ListaEspera
    {
        return ListaEspera::with('cliente.usuario')
            ->where('servicio_id', $servicioId)
            ->whereDate('fecha_objetivo', $fecha)
            ->where('estado', ListaEspera::ESTADO_EN_COLA)
            ->orderBy('orden')
            ->orderBy('id')
            ->first();
    }

    /** Emite una oferta con temporizador y programa el correo con enlace firmado. */
    private function emitirOferta(ListaEspera $lista, Cita $cita, Carbon $ahora): OfertaEspera
    {
        return DB::transaction(function () use ($lista, $cita, $ahora): OfertaEspera {
            $minutosVigencia = max(1, (int) Configuracion::obtener('WAITLIST_OFFER_MINUTES', 15));

            $expiraEn = $ahora->copy()->addMinutes($minutosVigencia);

            if ($expiraEn->gt($cita->fecha_inicio)) {
                $expiraEn = $cita->fecha_inicio->copy();
            }

            $oferta = new OfertaEspera([
                'lista_espera_id' => $lista->id,
                'cita_liberada_id' => $cita->id,
                'uuid_firma' => (string) Str::uuid(),
                'precio_ofertado_clp' => (int) $cita->precio_total_clp,
                'estado' => OfertaEspera::ESTADO_ENVIADA,
                'expira_en' => $expiraEn,
            ]);
            $oferta->created_at = $ahora;
            $oferta->save();

            $lista->update([
                'estado' => ListaEspera::ESTADO_OFERTADO,
                'oferta_expira_en' => $expiraEn,
            ]);

            $this->programarCorreoOferta($oferta, $lista);

            return $oferta;
        });
    }

    /** Reabre la ventana al primero de la cola cuando se agotó (RN-14). */
    private function reofertarAlPrimero(Cita $cita): void
    {
        if ((string) Configuracion::obtener('WAITLIST_ALLOW_REOFFER', 'true') !== 'true') {
            return;
        }

        $primera = ListaEspera::with('cliente.usuario')
            ->where('servicio_id', $cita->servicio_id)
            ->whereDate('fecha_objetivo', $cita->fecha_inicio->toDateString())
            ->where('estado', ListaEspera::ESTADO_EXPIRADO)
            ->orderBy('orden')
            ->orderBy('id')
            ->first();

        if (! $primera) {
            return;
        }

        $primera->update([
            'estado' => ListaEspera::ESTADO_EN_COLA,
            'oferta_expira_en' => null,
        ]);

        $this->ofertarCupo($cita);
    }

    /** Registra un cupo no reasignable por falta de antelación (RN-23). */
    private function registrarCupoNoReasignable(Cita $cita, Carbon $ahora): void
    {
        $existe = RegistroIncidente::query()
            ->where('tipo', 'OFERTA_EXPIRADA')
            ->where('entidad_ref_tipo', 'CITA')
            ->where('entidad_ref_id', $cita->id)
            ->exists();

        if ($existe) {
            return;
        }

        RegistroIncidente::create([
            'tipo' => 'OFERTA_EXPIRADA',
            'severidad' => 'Baja',
            'descripcion' => 'El cupo liberado de la cita '.$cita->id.' no alcanzó la antelación mínima para reasignarse.',
            'entidad_ref_tipo' => 'CITA',
            'entidad_ref_id' => $cita->id,
            'accion_contingencia' => 'El cupo no se reasignó; la lista de espera de ese día permanece vigente hasta vencer.',
            'created_at' => $ahora,
        ]);
    }

    /** Registra el correo de la oferta y despacha el job de envío. */
    private function programarCorreoOferta(OfertaEspera $oferta, ListaEspera $lista): void
    {
        $lista->loadMissing('cliente.usuario');
        $destinatario = $lista->cliente?->usuario?->email;

        if (! $destinatario) {
            return;
        }

        $correo = CorreoLog::create([
            'uuid_firma' => $oferta->uuid_firma,
            'tipo' => 'OFERTA_ESPERA',
            'destinatario' => $destinatario,
            'origen_tipo' => 'OFERTA_ESPERA',
            'origen_id' => $oferta->id,
            'estado' => 'PENDIENTE',
            'intentos' => 0,
        ]);

        EnviarOfertaEspera::dispatch($correo->id, $oferta->id);
    }
}
