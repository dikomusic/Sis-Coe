<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Persona extends Model
{
    protected $table = 'personas';

    protected $fillable = [
        'ci',
        'complemento',
        'nombres',
        'paterno',
        'materno',
        'fecha_nacimiento',
        'genero',
        'tipo_sangre',
        'telf_cel',
        'direccion',
        'foto',
        'tipo_persona'
    ];

    protected static function booted(): void
    {
        static::saving(function (Persona $persona) {
            foreach (['nombres', 'paterno', 'materno', 'ci', 'complemento', 'direccion'] as $campo) {
                if (isset($persona->{$campo}) && is_string($persona->{$campo})) {
                    $limpio = trim($persona->{$campo});
                    $ciUpper = mb_strtoupper($limpio, 'UTF-8');
                    if ($campo === 'ci' && (in_array($ciUpper, ['', 'SN', 'S/N', 'S/CI', 'SIN CI', '-', '0', 'N/A'], true) || str_starts_with($ciUpper, 'INST-'))) {
                        $persona->{$campo} = null;
                    } else {
                        $persona->{$campo} = $limpio !== '' ? $ciUpper : null;
                    }
                }
            }
            if (!empty($persona->tipo_persona)) {
                $tp = mb_strtoupper(trim($persona->tipo_persona), 'UTF-8');
                $persona->tipo_persona = $tp === 'SOCIO_TITULAR' ? 'SOCIO' : $tp;
            }
        });
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->paterno} {$this->materno}");
    }

    public function getCiCompletoAttribute(): string
    {
        $ciLimpio = is_string($this->ci) ? strtoupper(trim($this->ci)) : '';
        if ($ciLimpio === '' || str_starts_with($ciLimpio, 'INST-')) {
            return 'S/CI';
        }
        return $this->ci . ($this->complemento ? '-' . $this->complemento : '');
    }

    public function esSocioTitular(): bool
    {
        return $this->tipo_persona === 'SOCIO' || $this->socio()->exists();
    }

    public function esBeneficiario(): bool
    {
        return $this->tipo_persona === 'BENEFICIARIO' || $this->beneficiario()->exists();
    }

    public function socio()
    {
        return $this->hasOne(SocioTitular::class, 'persona_id');
    }

    public function socioTitular()
    {
        return $this->socio();
    }

    public function beneficiario()
    {
        return $this->hasOne(BeneficiarioTitular::class, 'persona_id');
    }

    public function beneficiarioTitular()
    {
        return $this->beneficiario();
    }

    public function particular()
    {
        return $this->hasOne(Particular::class, 'persona_id');
    }

    public function instructor()
    {
        return $this->hasOne(Instructor::class, 'persona_id');
    }

    public function credenciales()
    {
        return $this->hasMany(Credencial::class, 'persona_id');
    }

    public function documentosRespaldo()
    {
        return $this->hasMany(DocumentoRespaldo::class, 'persona_id');
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcion::class, 'persona_id');
    }

    public function getTipoClienteAttribute(): string
    {
        if ($this->tipo_persona === 'SOCIO' || $this->socio) return 'SOCIO';
        if ($this->tipo_persona === 'BENEFICIARIO' || $this->beneficiario) return 'BENEFICIARIO';
        return 'PARTICULAR';
    }
}
