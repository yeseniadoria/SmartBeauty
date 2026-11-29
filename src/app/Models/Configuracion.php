<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'clave',
        'valor',
    ];

    /** Devuelve el valor de una clave de configuración o el valor por defecto. */
    public static function obtener(string $clave, $default = null)
    {
        return static::query()->whereKey($clave)->value('valor') ?? $default;
    }
}
