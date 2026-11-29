<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExcepcionCalendario extends Model
{
    protected $table = 'excepciones_calendario';

    protected $fillable = [
        'tipo',
        'fecha_desde',
        'fecha_hasta',
        'hora_inicio',
        'hora_fin',
        'motivo',
        'profesional_id',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_desde' => 'date',
            'fecha_hasta' => 'date',
            'activo' => 'boolean',
        ];
    }

    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Profesional::class, 'profesional_id');
    }
}
