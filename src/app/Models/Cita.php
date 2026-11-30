<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cita extends Model
{
    protected $table = 'citas';

    /** Constantes de estado de la cita. */
    public const ESTADO_PENDIENTE_CONFIRMACION = 'PENDIENTE_CONFIRMACION';

    public const ESTADO_CONFIRMADA = 'CONFIRMADA';

    public const ESTADO_EN_ATENCION = 'EN_ATENCION';

    public const ESTADO_FINALIZADA = 'FINALIZADA';

    public const ESTADO_CANCELADA_A_TIEMPO = 'CANCELADA_A_TIEMPO';

    public const ESTADO_CANCELACION_TARDIA = 'CANCELACION_TARDIA';

    public const ESTADO_NO_SHOW = 'NO_SHOW';

    /**
     * Estados que liberan el puesto: no cuentan para la ocupación del bloque
     * ni bloquean la agenda de la profesional (RF-03 · RN-06/RN-08).
     *
     * @var list<string>
     */
    public const ESTADOS_LIBERAN_PUESTO = [
        self::ESTADO_CANCELADA_A_TIEMPO,
        self::ESTADO_CANCELACION_TARDIA,
        self::ESTADO_NO_SHOW,
    ];

    /**
     * Estados cancelables por la administración: cualquier cita que todavía no
     * ha ocurrido, sin importar su estado (pendiente, confirmada o en atención).
     * La cita igualmente debe tener hora futura (nunca se cancelan citas vencidas).
     *
     * @var list<string>
     */
    public const ESTADOS_CANCELABLES_ADMIN = [
        self::ESTADO_PENDIENTE_CONFIRMACION,
        self::ESTADO_CONFIRMADA,
        self::ESTADO_EN_ATENCION,
    ];

    protected $fillable = [
        'uuid',
        'cliente_id',
        'profesional_id',
        'servicio_id',
        'puesto_id',
        'precio_total_clp',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'motivo_cancel',
        'cancelada_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'cancelada_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Profesional::class, 'profesional_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function puesto(): BelongsTo
    {
        return $this->belongsTo(Puesto::class, 'puesto_id');
    }

    public function adicionales(): HasMany
    {
        return $this->hasMany(CitaAdicional::class, 'cita_id');
    }

    public function cicloRetoque(): HasOne
    {
        return $this->hasOne(CicloRetoque::class, 'cita_id');
    }

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaEspera::class, 'cita_liberada_id');
    }
}
