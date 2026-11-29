<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitaAdicional extends Model
{
    protected $table = 'cita_adicionales';

    /** La tabla solo define created_at (la fila es un snapshot inmutable — RN-25). */
    public const UPDATED_AT = null;

    protected $fillable = [
        'cita_id',
        'adicional_id',
        'precio_clp',
        'duracion_min',
    ];

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'cita_id');
    }

    public function adicional(): BelongsTo
    {
        return $this->belongsTo(Adicional::class, 'adicional_id');
    }
}
