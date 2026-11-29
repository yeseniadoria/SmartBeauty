<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /** Tabla de dominio del sistema. */
    protected $table = 'usuarios';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'email',
        'password_hash',
        'rol',
        'activo',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /** Contraseña usada por el guard de autenticación. */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class, 'usuario_id');
    }

    public function profesional(): HasOne
    {
        return $this->hasOne(Profesional::class, 'usuario_id');
    }

    public function incidentes(): HasMany
    {
        return $this->hasMany(RegistroIncidente::class, 'usuario_id');
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'ADMIN';
    }

    public function esProfesional(): bool
    {
        return $this->rol === 'PROFESIONAL';
    }

    public function esCliente(): bool
    {
        return $this->rol === 'CLIENTE';
    }
}
