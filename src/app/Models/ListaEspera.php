<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ListaEspera extends Model
{
    protected $table = 'lista_espera';

    protected $fillable = [
        'cliente_id',
        'servicio_id',
        'fecha_objetivo',
        'estado',
        'oferta_expira_en',
        'orden',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_objetivo' => 'date',
            'oferta_expira_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaEspera::class, 'lista_espera_id');
    }
}
