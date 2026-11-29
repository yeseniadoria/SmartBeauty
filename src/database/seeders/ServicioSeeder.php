<?php

namespace Database\Seeders;

use App\Models\Servicio;
use Illuminate\Database\Seeder;

class ServicioSeeder extends Seeder
{
    /**
     * 15 servicios base del catálogo. Idempotente por nombre.
     */
    public function run(): void
    {
        $servicios = [
            ['nombre' => 'Manicura tradicional', 'tipo_tecnica' => 'OTRO', 'duracion_min' => 45, 'precio_clp' => 12000, 'ciclo_retoque_dias' => null],
            ['nombre' => 'Pedicura tradicional', 'tipo_tecnica' => 'OTRO', 'duracion_min' => 60, 'precio_clp' => 15000, 'ciclo_retoque_dias' => null],
            ['nombre' => 'Esmaltado permanente (manicura rusa)', 'tipo_tecnica' => 'ESMALTADO', 'duracion_min' => 90, 'precio_clp' => 15000, 'ciclo_retoque_dias' => 21],
            ['nombre' => 'Esmaltado + baño de gel', 'tipo_tecnica' => 'ESMALTADO', 'duracion_min' => 105, 'precio_clp' => 17000, 'ciclo_retoque_dias' => 21],
            ['nombre' => 'Esmaltado + kapping gel', 'tipo_tecnica' => 'ACRILICO', 'duracion_min' => 105, 'precio_clp' => 19000, 'ciclo_retoque_dias' => 28],
            ['nombre' => 'Esmaltado + kapping poly gel', 'tipo_tecnica' => 'ACRILICO', 'duracion_min' => 120, 'precio_clp' => 20000, 'ciclo_retoque_dias' => 28],
            ['nombre' => 'Softgel', 'tipo_tecnica' => 'ACRILICO', 'duracion_min' => 120, 'precio_clp' => 25000, 'ciclo_retoque_dias' => 28],
            ['nombre' => 'Extensión poligel/acrigel — LARGO 1', 'tipo_tecnica' => 'ACRILICO', 'duracion_min' => 120, 'precio_clp' => 25000, 'ciclo_retoque_dias' => 28],
            ['nombre' => 'Extensión poligel/acrigel — LARGO 2', 'tipo_tecnica' => 'ACRILICO', 'duracion_min' => 135, 'precio_clp' => 28000, 'ciclo_retoque_dias' => 28],
            ['nombre' => 'Extensión poligel/acrigel — LARGO 3', 'tipo_tecnica' => 'ACRILICO', 'duracion_min' => 150, 'precio_clp' => 31000, 'ciclo_retoque_dias' => 28],
            ['nombre' => 'Esmaltado permanente en pies', 'tipo_tecnica' => 'ESMALTADO', 'duracion_min' => 60, 'precio_clp' => 18000, 'ciclo_retoque_dias' => 21],
            ['nombre' => 'Esmaltado permanente manos y pies', 'tipo_tecnica' => 'ESMALTADO', 'duracion_min' => 120, 'precio_clp' => 33000, 'ciclo_retoque_dias' => 21],
            ['nombre' => 'Spa / hidratación de manos', 'tipo_tecnica' => 'OTRO', 'duracion_min' => 30, 'precio_clp' => 10000, 'ciclo_retoque_dias' => null],
            ['nombre' => 'Retiro (sin servicio de reconstrucción)', 'tipo_tecnica' => 'OTRO', 'duracion_min' => 30, 'precio_clp' => 5000, 'ciclo_retoque_dias' => null],
            ['nombre' => 'Retiro de otro manicurista', 'tipo_tecnica' => 'OTRO', 'duracion_min' => 45, 'precio_clp' => 7000, 'ciclo_retoque_dias' => null],
        ];

        foreach ($servicios as $data) {
            Servicio::updateOrCreate(
                ['nombre' => $data['nombre']],
                [
                    'tipo_tecnica' => $data['tipo_tecnica'],
                    'duracion_min' => $data['duracion_min'],
                    'precio_clp' => $data['precio_clp'],
                    'ciclo_retoque_dias' => $data['ciclo_retoque_dias'],
                    'activo' => true,
                ]
            );
        }
    }
}
