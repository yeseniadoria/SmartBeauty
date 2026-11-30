<?php

namespace App\Services;

use App\Models\HorarioLaboral;
use App\Models\Profesional;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de horarios laborales por profesional — RN-22.
 */
class HorarioLaboralService
{
    /**
     * @return Collection<int, Profesional>
     */
    public function listarPorProfesional(): Collection
    {
        return Profesional::with(['usuario', 'horarios' => fn ($q) => $q->orderBy('dia_semana')->orderBy('hora_inicio')])
            ->where('activo', true)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): HorarioLaboral
    {
        return DB::transaction(function () use ($datos) {
            return HorarioLaboral::create($datos);
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(HorarioLaboral $horario, array $datos): HorarioLaboral
    {
        $horario->update($datos);

        return $horario;
    }

    public function eliminar(HorarioLaboral $horario): void
    {
        $horario->delete();
    }
}
