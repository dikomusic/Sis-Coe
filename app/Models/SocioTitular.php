<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocioTitular extends Model
{
    protected $table = 'socios_titulares';
    protected $primaryKey = 'id';

    protected $fillable = [
        'persona_id',
        'boleta_pago',
        'codigo_cossmil',
        'grado_id',
        'arma_id',
        'destino_id',
        'situacion_actual',
        'fecha_alta_ejercito',
        'fecha_alta_coe',
        'estado_socio',
    ];

    protected $casts = [
        'fecha_alta_ejercito' => 'date',
        'fecha_alta_coe' => 'date',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function gradoRel()
    {
        return $this->belongsTo(Grado::class, 'grado_id');
    }

    public function grado()
    {
        return $this->gradoRel();
    }

    public function gradoMilitar()
    {
        return $this->gradoRel();
    }

    public function armaRel()
    {
        return $this->belongsTo(ArmaEspecialidad::class, 'arma_id');
    }

    public function destinoRel()
    {
        return $this->belongsTo(Destino::class, 'destino_id');
    }

    public function beneficiarios()
    {
        return $this->hasMany(BeneficiarioTitular::class, 'socio_titular_id', 'id');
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

    public function fotoCossmil()
    {
        return $this->hasOne(DocumentoRespaldo::class, 'persona_id', 'persona_id')
            ->where('tipo_documento', 'COSSMIL');
    }

    // Accessors transparentes delegados a Persona y catálogos normalizados (3FN)
    public function getIdTitularAttribute(): int
    {
        return (int) $this->id;
    }

    public function getNombresAttribute(): ?string { return $this->persona?->nombres; }
    public function getPaternoAttribute(): ?string { return $this->persona?->paterno; }
    public function getMaternoAttribute(): ?string { return $this->persona?->materno; }
    public function getCiAttribute(): ?string { return $this->persona?->ci; }
    public function getFechaNacimientoAttribute() { return $this->persona?->fecha_nacimiento; }
    public function getTipoSangreAttribute(): ?string { return $this->persona?->tipo_sangre; }
    public function getDireccionAttribute(): ?string { return $this->persona?->direccion; }
    public function getTelfCelAttribute(): ?string { return $this->persona?->telf_cel; }
    public function getFotoAttribute(): ?string { return $this->persona?->foto; }
    public function getArmaEspecialidadAttribute(): ?string { return $this->armaRel?->nombre; }
    public function getDestinoAttribute(): ?string { return $this->destinoRel?->nombre; }
}
