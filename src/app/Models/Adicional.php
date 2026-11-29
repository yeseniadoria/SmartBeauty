<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Adicional extends Model
{
    protected $table = 'adicionales';

    protected $fillable = [
        'nombre',
        'tipo',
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

    public function precios(): HasMany
    {
        return $this->hasMany(AdicionalServicio::class, 'adicional_id');
    }

    public function citasAdicionales(): HasMany
    {
        return $this->hasMany(CitaAdicional::class, 'adicional_id');
    }

    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'adicionales_servicio', 'adicional_id', 'servicio_id')
            ->withPivot(['precio_clp', 'duracion_min']);
    }
}
