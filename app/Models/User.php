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

    public function isGuardiaSalonero(): bool
    {
        return $this->rol === 'GUARDIA_SALONERO';
    }

    public function puedeAccederGuardia(): bool
    {
        return in_array($this->rol, ['GUARDIA', 'GUARDIA_SALONERO', 'SUPERVISOR_GUARDIA', 'ADMIN']);
    }

    public function puedeRegistrarIngresosGuardia(): bool
    {
        return in_array($this->rol, ['GUARDIA', 'ADMIN']);
    }

    public function puedeGestionarGuardia(): bool
    {
        return in_array($this->rol, ['SUPERVISOR_GUARDIA', 'ADMIN']);
    }

    /**
     * Evalúa si el usuario se encuentra dentro de su horario de turno para realizar registros.
     * ADMIN y SUPERVISOR_GUARDIA siempre están habilitados; GUARDIA y GUARDIA_SALONERO dependen de su horario.
     */
    public function estadoHorarioGuardia(?\Carbon\CarbonInterface $momento = null): array
    {
        $ahora = $momento ? $momento->copy() : now();
        $minActual = ($ahora->hour * 60) + $ahora->minute;

        if ($this->isAdmin() || $this->isSupervisorGuardia()) {
            return [
                'en_horario' => true,
                'turno_nombre' => $this->isAdmin() ? 'Administrador' : 'Supervisor de Guardia',
                'horario' => 'Acceso permanente',
                'mensaje' => null,
            ];
        }

        if ($this->isGuardiaSalonero()) {
            $inicio = 8 * 60 + 30;  // 08:30
            $fin = 17 * 60 + 30;    // 17:30
            $enHorario = $minActual >= $inicio && $minActual <= $fin;

            return [
                'en_horario' => $enHorario,
                'turno_nombre' => 'Turno Salonero',
                'horario' => '08:30 – 17:30 (Lunes a Domingo)',
                'mensaje' => $enHorario
                    ? null
                    : 'Modo solo lectura: tu horario de Guardia Salonero es de 08:30 a 17:30. Fuera de este horario no puedes registrar novedades ni generar informes.',
            ];
        }

        if ($this->rol === 'GUARDIA') {
            $turno = $this->relationLoaded('guardiaTurno')
                ? $this->guardiaTurno
                : $this->guardiaTurno()->first();

            if (!$turno) {
                return [
                    'en_horario' => false,
                    'turno_nombre' => 'Sin turno asignado',
                    'horario' => 'Sin horario',
                    'mensaje' => 'Modo solo lectura: no tienes un turno asignado actualmente. Solicita al Supervisor de Guardia que te asigne un turno para poder registrar movimientos o novedades.',
                ];
            }

            $enHorario = match ($turno->codigo) {
                'MANANA' => $minActual >= (7 * 60) && $minActual <= (15 * 60),
                'TARDE' => $minActual >= (15 * 60) && $minActual <= (23 * 60),
                'NOCHE' => $minActual >= (23 * 60) || $minActual <= (7 * 60),
                default => false,
            };

            return [
                'en_horario' => $enHorario,
                'turno_nombre' => $turno->nombre,
                'horario' => $turno->horario,
                'mensaje' => $enHorario
                    ? null
                    : "Modo solo lectura: tu turno asignado es {$turno->nombre} ({$turno->horario}). Fuera de tu horario solo puedes consultar la información.",
            ];
        }

        return [
            'en_horario' => false,
            'turno_nombre' => 'Sin acceso',
            'horario' => '—',
            'mensaje' => 'No tienes permiso operativo en Guardia.',
        ];
    }

    public function enHorarioGuardia(): bool
    {
        return (bool) ($this->estadoHorarioGuardia()['en_horario'] ?? false);
    }

    public function guardiaTurno(): HasOne
    {
        return $this->hasOne(GuardiaTurno::class, 'user_id');
    }
}