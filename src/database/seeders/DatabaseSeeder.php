<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Orden respetando dependencias de llaves foráneas.
     */
    public function run(): void
    {
        $this->call([
            UsuarioSeeder::class,
            PuestoSeeder::class,
            ServicioSeeder::class,
            AdicionalSeeder::class,        // incluye el pivot adicionales_servicio
            HorarioLaboralSeeder::class,
            ConfiguracionSeeder::class,
            ExcepcionCalendarioSeeder::class,
        ]);
    }
}
