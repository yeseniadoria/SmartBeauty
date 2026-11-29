<?php

namespace App\Services;

use App\Models\Cita;
use Illuminate\Support\Facades\DB;

class ConfirmarCitaService
{
    public const CONFIRMADA = 'confirmada';

    public const YA_CONFIRMADA = 'ya_confirmada';

    public const NO_CONFIRMABLE = 'no_confirmable';

    public function confirmar(string $uuid): string
    {
        return DB::transaction(function () use ($uuid): string {
            $cita = Cita::where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cita->estado === Cita::ESTADO_CONFIRMADA) {
                return self::YA_CONFIRMADA;
            }

            if (
                $cita->estado !== Cita::ESTADO_PENDIENTE_CONFIRMACION
                || ! $cita->fecha_inicio->isFuture()
            ) {
                return self::NO_CONFIRMABLE;
            }

            $cita->update(['estado' => Cita::ESTADO_CONFIRMADA]);

            return self::CONFIRMADA;
        });
    }
}
