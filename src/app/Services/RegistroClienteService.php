<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Alta pública de clientas — RF-01.
 *
 * Registra un usuario con rol CLIENTE y su fila de dominio en `clientes`.
 */
class RegistroClienteService
{
    /**
     * @param  array{nombre: string, email: string, password: string, telefono?: string|null}  $datos
     */
    public function registrar(array $datos): User
    {
        return DB::transaction(function () use ($datos) {
            $usuario = User::create([
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'password_hash' => Hash::make($datos['password']),
                'rol' => 'CLIENTE',
                'activo' => true,
            ]);

            $cliente = new Cliente(['usuario_id' => $usuario->id]);
            $cliente->asignarTelefonoDesdeTexto($datos['telefono'] ?? null);
            $cliente->save();

            return $usuario;
        });
    }
}
