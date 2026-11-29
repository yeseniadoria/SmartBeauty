<?php

namespace App\Services;

use App\Models\Puesto;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lógica de dominio de puestos físicos — RF-02.
 */
class PuestoService
{
    /**
     * @return Collection<int, Puesto>
     */
    public function listarTodos(): Collection
    {
        return Puesto::orderBy('codigo')->get();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Puesto
    {
        return Puesto::create($datos);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Puesto $puesto, array $datos): Puesto
    {
        $puesto->update($datos);

        return $puesto;
    }

    public function deshabilitar(Puesto $puesto): void
    {
        $puesto->update(['activo' => false]);
    }

    public function habilitar(Puesto $puesto): void
    {
        $puesto->update(['activo' => true]);
    }
}
