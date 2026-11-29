<?php

namespace Database\Seeders;

use App\Models\Puesto;
use Illuminate\Database\Seeder;

class PuestoSeeder extends Seeder
{
    /** Puestos físicos del salón. */
    public function run(): void
    {
        Puesto::updateOrCreate(
            ['codigo' => 'P-01'],
            ['nombre' => 'Puesto 1', 'activo' => true]
        );

        Puesto::updateOrCreate(
            ['codigo' => 'P-02'],
            ['nombre' => 'Puesto 2', 'activo' => true]
        );
    }
}
