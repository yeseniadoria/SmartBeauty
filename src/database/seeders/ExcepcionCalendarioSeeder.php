<?php

namespace Database\Seeders;

use App\Models\ExcepcionCalendario;
use Illuminate\Database\Seeder;

class ExcepcionCalendarioSeeder extends Seeder
{
    /**
     * Excepción global de cierre (feriado) para un día futuro.
     * profesional_id = null => aplica a todo el salón.
     */
    public function run(): void
    {
        $fecha = now()->addDays(10)->toDateString();

        ExcepcionCalendario::updateOrCreate(
            [
                'tipo' => 'CIERRE',
                'fecha_desde' => $fecha,
                'fecha_hasta' => $fecha,
                'profesional_id' => null,
            ],
            [
                'motivo' => 'Feriado legal',
                'activo' => true,
            ]
        );
    }
}
