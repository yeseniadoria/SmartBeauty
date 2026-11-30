<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Profesional;
use App\Models\Puesto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    /**
     * Crea usuarios de dominio (admin, profesionales y clientes) con sus
     * filas asociadas. Idempotente por email.
     */
    public function run(): void
    {
        // Administradora.
        User::updateOrCreate(
            ['email' => 'admin@linadiosanails.cl'],
            [
                'nombre' => 'Lina Diosa (Administradora)',
                'password_hash' => Hash::make('Admin123!'),
                'rol' => 'ADMIN',
                'activo' => true,
            ]
        );

        // Profesionales.
        $profesionales = [
            [
                'nombre' => 'Camila Fuentes',
                'email' => 'camila@linadiosanails.cl',
                'especialidad' => 'Uñas acrílicas / esculpidas',
                'color_agenda' => '#EC4899',
            ],
            [
                'nombre' => 'Daniela Pérez',
                'email' => 'daniela@linadiosanails.cl',
                'especialidad' => 'Esmaltado permanente / rusa',
                'color_agenda' => '#8B5CF6',
            ],
        ];

        $puestosDisponibles = Puesto::where('activo', true)->orderBy('id')->pluck('id')->all();
        $indicePuesto = 0;

        foreach ($profesionales as $data) {
            $usuario = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'nombre' => $data['nombre'],
                    'password_hash' => Hash::make('Demo1234!'),
                    'rol' => 'PROFESIONAL',
                    'activo' => true,
                ]
            );

            Profesional::updateOrCreate(
                ['usuario_id' => $usuario->id],
                [
                    'puesto_id' => $puestosDisponibles[$indicePuesto] ?? null,
                    'especialidad' => $data['especialidad'],
                    'color_agenda' => $data['color_agenda'],
                    'activo' => true,
                ]
            );

            $indicePuesto++;
        }

        // Clientes.
        $clientes = [
            ['nombre' => 'Clienta Demo 1', 'email' => 'cliente1@demo.cl'],
            ['nombre' => 'Clienta Demo 2', 'email' => 'cliente2@demo.cl'],
        ];

        foreach ($clientes as $data) {
            $usuario = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'nombre' => $data['nombre'],
                    'password_hash' => Hash::make('Demo1234!'),
                    'rol' => 'CLIENTE',
                    'activo' => true,
                ]
            );

            Cliente::updateOrCreate(['usuario_id' => $usuario->id]);
        }
    }
}
