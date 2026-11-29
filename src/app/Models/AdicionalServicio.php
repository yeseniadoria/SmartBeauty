<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdicionalServicio extends Model
{
    protected $table = 'adicionales_servicio';

    public $timestamps = false;

    protected $fillable = [
        'adicional_id',
        'servicio_id',
        'precio_clp',
        'duracion_min',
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

    public function adicional(): BelongsTo
    {
        return $this->belongsTo(Adicional::class, 'adicional_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }
}
