<?php

namespace Database\Seeders;

use App\Models\HorarioLaboral;
use App\Models\Profesional;
use Illuminate\Database\Seeder;

class HorarioLaboralSeeder extends Seeder
{
    /**
     * Horario semanal completo (lunes=1 ... domingo=7) para cada profesional.
     */
    public function run(): void
    {
        foreach (Profesional::all() as $profesional) {
            foreach (range(1, 7) as $dia) {
                HorarioLaboral::updateOrCreate(
                    [
                        'profesional_id' => $profesional->id,
                        'dia_semana' => $dia,
                    ],
                    [
                        'hora_inicio' => '09:00:00',
                        'hora_fin' => '20:00:00',
                        'activo' => true,
                    ]
                );
            }
        }
    }
}
