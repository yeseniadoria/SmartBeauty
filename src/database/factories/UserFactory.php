<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Contraseña compartida por las instancias creadas en una misma corrida.
     */
    protected static ?string $password;

    /**
     * Estado por defecto alineado con la tabla `usuarios` (RNF-02).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => static::$password ??= Hash::make('password'),
            'rol' => 'CLIENTE',
            'activo' => true,
        ];
    }
}
