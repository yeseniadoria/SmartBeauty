<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'usuario_id',
        'telefono_cifrado',
        'telefono_hash',
        'observaciones',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class, 'cliente_id');
    }

    public function listaEspera(): HasMany
    {
        return $this->hasMany(ListaEspera::class, 'cliente_id');
    }

    public function ciclosRetoque(): HasMany
    {
        return $this->hasMany(CicloRetoque::class, 'cliente_id');
    }

    /**
     * Devuelve el teléfono enmascarado. El valor descifrado aún no está disponible,
     * por lo que se muestran los últimos 4 dígitos del hash (o "****").
     */
    public function getTelefonoEnmascaradoAttribute(): ?string
    {
        if (empty($this->telefono_cifrado) && empty($this->telefono_hash)) {
            return null;
        }

        $ultimos4 = $this->telefono_hash ? substr($this->telefono_hash, -4) : '****';

        return '+56 9 **** '.$ultimos4;
    }
}
