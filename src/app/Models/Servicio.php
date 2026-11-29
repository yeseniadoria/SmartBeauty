<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Servicio extends Model
{
    protected $table = 'servicios';

    protected $fillable = [
        'nombre',
        'descripcion',
        'precio_clp',
        'duracion_min',
        'tipo_tecnica',
        'ciclo_retoque_dias',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class, 'servicio_id');
    }

    public function adicionalesServicio(): HasMany
    {
        return $this->hasMany(AdicionalServicio::class, 'servicio_id');
    }

    public function listaEspera(): HasMany
    {
        return $this->hasMany(ListaEspera::class, 'servicio_id');
    }

    public function ciclosRetoque(): HasMany
    {
        return $this->hasMany(CicloRetoque::class, 'servicio_id');
    }

    /** Solo servicios activos. */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
