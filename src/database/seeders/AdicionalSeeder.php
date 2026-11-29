<?php

namespace Database\Seeders;

use App\Models\Adicional;
use App\Models\AdicionalServicio;
use App\Models\Servicio;
use Illuminate\Database\Seeder;

class AdicionalSeeder extends Seeder
{
    /**
     * Servicios (por nombre exacto) usados para precificar los add-ons.
     * Se localizan por nombre para obtener los IDs reales.
     */
    private array $nombresServicio = [
        3 => 'Esmaltado permanente (manicura rusa)',
        4 => 'Esmaltado + baño de gel',
        5 => 'Esmaltado + kapping gel',
        6 => 'Esmaltado + kapping poly gel',
        7 => 'Softgel',
        8 => 'Extensión poligel/acrigel — LARGO 1',
        9 => 'Extensión poligel/acrigel — LARGO 2',
        10 => 'Extensión poligel/acrigel — LARGO 3',
    ];

    /**
     * Crea los 4 adicionales y su precio exacto por servicio (pivot).
     */
    public function run(): void
    {
        // Resolver IDs reales de los servicios por nombre.
        $ids = [];
        foreach ($this->nombresServicio as $numero => $nombre) {
            $servicio = Servicio::where('nombre', $nombre)->first();
            if ($servicio) {
                $ids[$numero] = $servicio->id;
            }
        }

        $definiciones = [
            [
                'nombre' => 'Diseño 2 por mano',
                'tipo' => 'DISENO',
                'precios' => array_fill_keys([3, 4, 5, 6, 7, 8, 9, 10], 2000),
            ],
            [
                'nombre' => 'Diseño full',
                'tipo' => 'DISENO',
                'precios' => [3 => 4000, 4 => 4000, 8 => 4000, 9 => 4000, 10 => 4000, 5 => 5000, 6 => 5000, 7 => 5000],
            ],
            [
                'nombre' => 'Retiro de trabajo propio (con servicio)',
                'tipo' => 'RETIRO',
                'precios' => array_fill_keys([3, 4, 5, 6, 7, 8, 9, 10], 0),
            ],
            [
                'nombre' => 'Retiro de acrílico (con servicio)',
                'tipo' => 'RETIRO',
                'precios' => array_fill_keys([3, 4, 5, 6, 7, 8, 9, 10], 10000),
            ],
        ];

        foreach ($definiciones as $definicion) {
            $adicional = Adicional::updateOrCreate(
                ['nombre' => $definicion['nombre']],
                ['tipo' => $definicion['tipo'], 'activo' => true]
            );

            foreach ($definicion['precios'] as $numeroServicio => $precio) {
                if (! isset($ids[$numeroServicio])) {
                    continue;
                }

                AdicionalServicio::updateOrCreate(
                    [
                        'adicional_id' => $adicional->id,
                        'servicio_id' => $ids[$numeroServicio],
                    ],
                    [
                        'precio_clp' => $precio,
                        'duracion_min' => 0,
                        'activo' => true,
                    ]
                );
            }
        }
    }
}
