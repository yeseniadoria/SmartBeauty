<?php

namespace App\Services;

use App\Models\Adicional;
use App\Models\AdicionalServicio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de dominio de adicionales y su precio por servicio — RF-02.
 */
class AdicionalService
{
    /**
     * Lista los adicionales con sus precios por servicio precargados.
     *
     * @return Collection<int, Adicional>
     */
    public function listarConPrecios(): Collection
    {
        return Adicional::with('precios')->orderBy('nombre')->get();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Adicional
    {
        return Adicional::create($datos);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Adicional $adicional, array $datos): Adicional
    {
        $adicional->update($datos);

        return $adicional;
    }

    public function deshabilitar(Adicional $adicional): void
    {
        $adicional->update(['activo' => false]);
    }

    public function habilitar(Adicional $adicional): void
    {
        $adicional->update(['activo' => true]);
    }

    /**
     * Upsert de precios por servicio en la tabla pivot `adicionales_servicio`.
     *
     * Cada entrada es `servicio_id => precio_clp` (escalar) o bien un arreglo
     * `['precio_clp' => int, 'duracion_min' => int]` (la duración es opcional).
     *
     * @param  array<int|string, int|string|array<string, mixed>|null>  $preciosPorServicioId
     */
    public function sincronizarPrecios(Adicional $adicional, array $preciosPorServicioId): void
    {
        DB::transaction(function () use ($adicional, $preciosPorServicioId): void {
            foreach ($preciosPorServicioId as $servicioId => $valor) {
                $duracion = null;

                if (is_array($valor)) {
                    $precio = (int) ($valor['precio_clp'] ?? 0);
                    if (array_key_exists('duracion_min', $valor) && $valor['duracion_min'] !== null) {
                        $duracion = (int) $valor['duracion_min'];
                    }
                } else {
                    $precio = (int) $valor;
                }

                $atributos = [
                    'precio_clp' => $precio,
                    'activo' => true,
                ];

                // Solo sobreescribe la duración cuando viene informada; así no se
                // borra un valor existente al guardar únicamente el precio.
                if ($duracion !== null) {
                    $atributos['duracion_min'] = $duracion;
                }

                AdicionalServicio::updateOrCreate(
                    [
                        'adicional_id' => $adicional->id,
                        'servicio_id' => (int) $servicioId,
                    ],
                    $atributos,
                );
            }
        });
    }
}
