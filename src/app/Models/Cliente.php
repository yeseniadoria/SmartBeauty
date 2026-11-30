<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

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
     * Guarda el teléfono cifrado en reposo y su hash para unicidad (RNF-05).
     */
    public function asignarTelefonoDesdeTexto(?string $telefono): void
    {
        $normalizado = preg_replace('/\D/', '', (string) $telefono);

        if ($normalizado === '') {
            $this->telefono_cifrado = null;
            $this->telefono_hash = null;

            return;
        }

        $this->telefono_hash = hash('sha256', $normalizado);
        $this->telefono_cifrado = Crypt::encryptString($normalizado);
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
