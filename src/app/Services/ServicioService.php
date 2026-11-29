<?php

namespace App\Services;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lógica de dominio del catálogo de servicios — RF-02.
 */
class ServicioService
{
    /**
     * @return Collection<int, Servicio>
     */
    public function listarTodos(): Collection
    {
        return Servicio::orderBy('nombre')->get();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Servicio
    {
        return Servicio::create($datos);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Servicio $servicio, array $datos): Servicio
    {
        $servicio->update($datos);

        return $servicio;
    }

    public function deshabilitar(Servicio $servicio): void
    {
        $servicio->update(['activo' => false]);
    }

    public function habilitar(Servicio $servicio): void
    {
        $servicio->update(['activo' => true]);
    }
}
