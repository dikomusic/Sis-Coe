<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'rol',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'rol' => 'string',
    ];

    // Métodos útiles para verificar rol
    public function isAdmin(): bool
    {
        return $this->rol === 'ADMIN';
    }

    public function isUsuario(): bool
    {
        return $this->rol === 'USUARIO';
    }

    public function isInvitado(): bool
    {
        return $this->rol === 'INVITADO';
    }

    public function isCajero(): bool
    {
        return in_array($this->rol, ['CAJERO', 'CAJAS', 'ADMIN']);
    }

    public function isGuardia(): bool
    {
        return in_array($this->rol, ['GUARDIA', 'ADMIN']);
    }

    public function isSupervisorGuardia(): bool
    {
        return $this->rol === 'SUPERVISOR_GUARDIA';
    }

    public function puedeAccederGuardia(): bool
    {
        return in_array($this->rol, ['GUARDIA', 'SUPERVISOR_GUARDIA', 'ADMIN']);
    }

    public function puedeRegistrarIngresosGuardia(): bool
    {
        return in_array($this->rol, ['GUARDIA', 'ADMIN']);
    }

    public function puedeGestionarGuardia(): bool
    {
        return in_array($this->rol, ['SUPERVISOR_GUARDIA', 'ADMIN']);
    }

    public function guardiaTurno(): HasOne
    {
        return $this->hasOne(GuardiaTurno::class, 'user_id');
    }
}