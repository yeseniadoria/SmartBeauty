<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

    /** Nombre comercial del negocio mostrado en la interfaz y en los correos. */
    public static function nombreNegocio(): string
    {
        return (string) static::obtener('BUSINESS_NAME', 'Lina Diosa Nails');
    }

    /** URL pública del logo del negocio, o null si todavía no se ha cargado uno. */
    public static function logoUrl(): ?string
    {
        $ruta = static::obtener('BUSINESS_LOGO_PATH');

        if (! $ruta) {
            return null;
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disco */
        $disco = Storage::disk('public');

        return $disco->url($ruta);
    }
}
