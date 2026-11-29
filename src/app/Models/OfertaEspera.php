<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfertaEspera extends Model
{
    protected $table = 'ofertas_espera';

    /** Constantes de estado de la oferta. */
    public const ESTADO_ENVIADA = 'ENVIADA';

    public const ESTADO_ACEPTADA = 'ACEPTADA';

    public const ESTADO_RECHAZADA = 'RECHAZADA';

    public const ESTADO_EXPIRADA = 'EXPIRADA';

    /** La tabla solo define created_at. */
    public $timestamps = false;

    protected $fillable = [
        'lista_espera_id',
        'cita_liberada_id',
        'uuid_firma',
        'precio_ofertado_clp',
        'estado',
        'expira_en',
        'resuelta_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expira_en' => 'datetime',
            'resuelta_en' => 'datetime',
        ];
    }

    public function listaEspera(): BelongsTo
    {
        return $this->belongsTo(ListaEspera::class, 'lista_espera_id');
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'cita_liberada_id');
    }
}
