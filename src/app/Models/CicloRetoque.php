<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CicloRetoque extends Model
{
    protected $table = 'ciclos_retoque';

    /** Constantes de estado del ciclo de retoque. */
    public const ESTADO_PENDIENTE_RECORDATORIO = 'PENDIENTE_RECORDATORIO';

    public const ESTADO_RECORDADO = 'RECORDADO';

    public const ESTADO_ATENDIDO = 'ATENDIDO';

    public const ESTADO_DESCARTADO = 'DESCARTADO';

    protected $fillable = [
        'cliente_id',
        'cita_id',
        'servicio_id',
        'fecha_estimada',
        'estado',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_estimada' => 'date',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'cita_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }
}
