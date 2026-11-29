<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CorreoLog extends Model
{
    protected $table = 'correo_log';

    protected $fillable = [
        'uuid_firma',
        'tipo',
        'destinatario',
        'origen_tipo',
        'origen_id',
        'estado',
        'intentos',
        'error_msg',
        'enviado_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enviado_en' => 'datetime',
            'intentos' => 'integer',
        ];
    }
}
