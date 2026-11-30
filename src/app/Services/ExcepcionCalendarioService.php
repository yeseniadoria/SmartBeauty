<?php

namespace App\Services;

use App\Models\ExcepcionCalendario;
use Illuminate\Database\Eloquent\Collection;

/**
 * Gestión de excepciones de calendario — RN-22.
 */
class ExcepcionCalendarioService
{
    /**
     * @return Collection<int, ExcepcionCalendario>
     */
    public function listar(): Collection
    {
        return ExcepcionCalendario::with('profesional.usuario')
            ->orderByDesc('fecha_desde')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): ExcepcionCalendario
    {
        return ExcepcionCalendario::create($datos);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(ExcepcionCalendario $excepcion, array $datos): ExcepcionCalendario
    {
        $excepcion->update($datos);

        return $excepcion;
    }

    public function deshabilitar(ExcepcionCalendario $excepcion): void
    {
        $excepcion->update(['activo' => false]);
    }

    public function habilitar(ExcepcionCalendario $excepcion): void
    {
        $excepcion->update(['activo' => true]);
    }
}
