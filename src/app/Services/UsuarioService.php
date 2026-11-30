<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Profesional;
use App\Models\Puesto;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Alta y gestión de usuarios y especialistas — RF-01.
 */
class UsuarioService
{
    /**
     * @return Collection<int, User>
     */
    public function listar(): Collection
    {
        return User::with(['cliente', 'profesional'])
            ->orderByRaw("CASE rol WHEN 'ADMIN' THEN 1 WHEN 'PROFESIONAL' THEN 2 ELSE 3 END")
            ->orderBy('nombre')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): User
    {
        return DB::transaction(function () use ($datos) {
            $usuario = User::create([
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'password_hash' => Hash::make($datos['password']),
                'rol' => $datos['rol'],
                'activo' => $datos['activo'] ?? true,
            ]);

            $this->sincronizarPerfil($usuario, $datos);

            return $usuario;
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(User $usuario, array $datos): User
    {
        return DB::transaction(function () use ($usuario, $datos) {
            $atributos = [
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'rol' => $datos['rol'],
                'activo' => $datos['activo'] ?? $usuario->activo,
            ];

            if (! empty($datos['password'])) {
                $atributos['password_hash'] = Hash::make($datos['password']);
            }

            $usuario->update($atributos);

            $this->sincronizarPerfil($usuario->fresh(), $datos);

            return $usuario;
        });
    }

    public function deshabilitar(User $usuario): void
    {
        $usuario->update(['activo' => false]);
        $usuario->profesional()->update(['activo' => false]);
    }

    public function habilitar(User $usuario): void
    {
        $usuario->update(['activo' => true]);
        $usuario->profesional()->update(['activo' => true]);
    }

    /**
     * Actualiza el perfil propio de un especialista (especialidad y color de agenda).
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizarPerfilProfesional(User $usuario, array $datos): void
    {
        $usuario->profesional?->update([
            'especialidad' => $datos['especialidad'] ?? $usuario->profesional->especialidad,
            'color_agenda' => $datos['color_agenda'],
        ]);
    }

    /**
     * Asegura que exista la fila de perfil del rol del usuario y elimina las que ya no correspondan.
     *
     * @param  array<string, mixed>  $datos
     */
    private function sincronizarPerfil(User $usuario, array $datos): void
    {
        if ($usuario->rol === 'PROFESIONAL') {
            $puestoId = $this->resolverPuesto($datos['puesto_id'] ?? null);

            Profesional::updateOrCreate(
                ['usuario_id' => $usuario->id],
                [
                    'puesto_id' => $puestoId,
                    'especialidad' => $datos['especialidad'] ?? null,
                    'color_agenda' => $datos['color_agenda'] ?? '#EC4899',
                    'activo' => $usuario->activo,
                ]
            );

            Cliente::where('usuario_id', $usuario->id)->delete();

            return;
        }

        if ($usuario->rol === 'CLIENTE') {
            $cliente = Cliente::firstOrNew(['usuario_id' => $usuario->id]);

            if (! empty($datos['telefono'])) {
                $cliente->asignarTelefonoDesdeTexto($datos['telefono']);
            }

            $cliente->save();

            Profesional::where('usuario_id', $usuario->id)->delete();

            return;
        }

        // ADMIN: no requiere fila de perfil.
        Cliente::where('usuario_id', $usuario->id)->delete();
        Profesional::where('usuario_id', $usuario->id)->delete();
    }

    /**
     * Resuelve el puesto para una profesional: usa el indicado o asigna
     * el primer puesto activo libre.
     */
    private function resolverPuesto(?int $puestoId): ?int
    {
        if ($puestoId !== null) {
            return $puestoId;
        }

        $ocupados = Profesional::whereNotNull('puesto_id')->pluck('puesto_id')->all();

        return Puesto::where('activo', true)
            ->whereNotIn('id', $ocupados)
            ->orderBy('id')
            ->value('id');
    }
}
