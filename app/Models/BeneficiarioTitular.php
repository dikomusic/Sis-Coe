<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class BeneficiarioTitular extends Model
{
    use HasFactory;

    protected $table = 'beneficiarios_titulares';
    protected $primaryKey = 'id';

    protected $fillable = [
        'socio_titular_id',
        'persona_id',
        'parentesco_id',
        'codigo_cossmil',
        'fecha_alta_coe',
        'estado_beneficiario',
        'estado_por_titular',
        'observacion',
    ];

    protected $casts = [
        'fecha_alta_coe' => 'date',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function titular()
    {
        return $this->belongsTo(SocioTitular::class, 'socio_titular_id', 'id');
    }

    public function socioTitular()
    {
        return $this->titular();
    }

    public function parentescoRel()
    {
        return $this->belongsTo(Parentesco::class, 'parentesco_id');
    }

    public function credenciales()
    {
        return $this->hasMany(Credencial::class, 'persona_id', 'persona_id');
    }

    public function documentos()
    {
        return $this->hasMany(DocumentoRespaldo::class, 'persona_id', 'persona_id');
    }

    public function documentosRespaldos()
    {
        return $this->documentos();
    }

    /**
     * Normativa COE: los hijos beneficiarios pasan a BAJA al cumplir 25 años.
     */
    public function verificarBajaPorEdad(): void
    {
        $aplicaLimite = (bool) ($this->parentescoRel?->aplica_limite_edad ?? false);
        $fechaNac = $this->persona?->fecha_nacimiento;

        if (!$aplicaLimite || !$fechaNac) {
            return;
        }

        $edad = Carbon::parse($fechaNac)->age;

        if ($edad >= 25) {
            $this->estado_beneficiario = 'BAJA';
            $this->observacion = 'Baja automática por mayoría de edad (25 años según normativa COE).';
            $this->saveQuietly();
        }
    }

    // Accessors transparentes hacia Persona y Parentesco (3FN)
    public function getIdTitularAttribute(): int { return (int) $this->socio_titular_id; }
    public function getIdBeneficiarioAttribute(): int { return (int) $this->id; }
    public function getNombresAttribute(): ?string { return $this->persona?->nombres; }
    public function getPaternoAttribute(): ?string { return $this->persona?->paterno; }
    public function getMaternoAttribute(): ?string { return $this->persona?->materno; }
    public function getCiAttribute(): ?string { return $this->persona?->ci; }
    public function getFechaNacimientoAttribute() { return $this->persona?->fecha_nacimiento; }
    public function getTipoSangreAttribute(): ?string { return $this->persona?->tipo_sangre; }
    public function getTelfCelAttribute(): ?string { return $this->persona?->telf_cel; }
    public function getFotoAttribute(): ?string { return $this->persona?->foto; }
    public function getParentescoAttribute(): ?string { return $this->parentescoRel?->nombre; }
}
