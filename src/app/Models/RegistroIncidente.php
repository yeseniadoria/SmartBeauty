<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroIncidente extends Model
{
    protected $table = 'registro_incidentes';

    /** La tabla solo define created_at. */
    public $timestamps = false;

    protected $fillable = [
        'tipo',
        'severidad',
        'descripcion',
        'entidad_ref_tipo',
        'entidad_ref_id',
        'accion_contingencia',
        'usuario_id',
        'created_at',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
