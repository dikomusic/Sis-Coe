<?php

namespace App\Modules\Cajas\Services;

use App\Models\Persona;
use App\Modules\Cajas\Contracts\PersonaRepositoryInterface;
use App\Modules\Cajas\DTOs\ClienteVentanillaDTO;
use App\Modules\Cajas\DTOs\RegistrarParticularDTO;

class ClienteVentanillaService
{
    public function __construct(
        protected PersonaRepositoryInterface $personaRepo
    ) {}

    /**
     * Buscar personas por CI, nombre o apellido y retornar payloads operativos limpios.
     */
    public function buscarClientes(string $termino, int $limite = 15): array
    {
        $terminoLimpio = trim($termino);
        if (strlen($terminoLimpio) < 2) {
            return [];
        }

        return $this->personaRepo
            ->buscarPorCiONombre($terminoLimpio, $limite)
            ->map(fn(Persona $p) => $this->construirDTO($p)->toArray())
            ->values()
            ->all();
    }

    /**
     * Resolver cliente preseleccionado desde query string (persona_id o search por CI).
     */
    public function resolverPreseleccion(?int $personaId, ?string $ci): ?array
    {
        $persona = null;

        if ($personaId) {
            $persona = $this->personaRepo->buscarPorId($personaId);
        } elseif ($ci && trim($ci) !== '') {
            $persona = $this->personaRepo->buscarPorCiExacto($ci);
        }

        return $persona ? $this->construirDTO($persona)->toArray() : null;
    }

    /**
     * Registrar un nuevo alumno particular y devolver su DTO operativo.
     */
    public function registrarParticularRapido(RegistrarParticularDTO $dto): array
    {
        $persona = $this->personaRepo->crearParticular($dto);

        return $this->construirDTO($persona)->toArray();
    }

    /**
     * Construir el DTO operativo de ventanilla (sin enlaces de historial innecesarios).
     */
    public function construirDTO(Persona $p): ClienteVentanillaDTO
    {
        $ultimaInscripcion = $p->inscripciones()
            ->with(['tarjeta', 'horarioCurso.disciplina', 'tarifa'])
            ->latest('id')
            ->first();

        $tarjeta = $ultimaInscripcion?->tarjeta;
        $tarjetaValida = $tarjeta ? $tarjeta->esValida() : false;

        $cursosActivos = $p->inscripciones()
            ->where('estado', 'ACTIVA')
            ->where(function ($q) {
                $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', now()->toDateString());
            })
            ->with(['horarioCurso.disciplina', 'tarjeta'])
            ->get()
            ->map(fn($ins) => [
                'disciplina' => $ins->horarioCurso?->disciplina?->nombre ?? 'Curso',
                'horario' => $ins->horarioCurso
                    ? (substr($ins->horarioCurso->hora_inicio, 0, 5) . '-' . substr($ins->horarioCurso->hora_fin, 0, 5))
                    : '',
                'vence' => $ins->fecha_fin ? date('d/m/Y', strtotime($ins->fecha_fin)) : '',
                'tarjeta_url' => $ins->tarjeta ? route('cajas.tarjeta', ['id' => $ins->tarjeta->id]) : null,
            ])
            ->values()
            ->all();

        $ultimoHorario = $ultimaInscripcion?->horarioCurso;

        return new ClienteVentanillaDTO(
            id: $p->id,
            nombreCompleto: $p->nombre_completo,
            ci: $p->ci_completo,
            tipoPersona: strtoupper($p->tipo_persona ?? 'PARTICULAR'),
            grado: $p->socioTitular?->grado?->descripcion ?? null,
            telefono: $p->telefono ?? $p->telf_cel,
            esSocio: $p->esSocioTitular(),
            esBeneficiario: $p->esBeneficiario(),
            estaActivo: $tarjetaValida,
            tarjetaActiva: $tarjetaValida,
            tarjetaCodigo: $tarjeta?->codigo_tarjeta,
            tarjetaId: $tarjeta?->id,
            tarjetaUrl: $tarjeta ? route('cajas.tarjeta', ['id' => $tarjeta->id]) : null,
            tarjetaVence: $tarjeta?->fecha_vencimiento ? $tarjeta->fecha_vencimiento->format('d/m/Y') : null,
            diasRestantes: $tarjeta ? $tarjeta->diasRestantes() : 0,
            ultimaDisciplina: $ultimoHorario?->disciplina?->nombre,
            ultimoCurso: $ultimaInscripcion ? [
                'disciplina_id' => $ultimoHorario?->disciplina_id,
                'disciplina_nombre' => $ultimoHorario?->disciplina?->nombre,
                'horario_id' => $ultimaInscripcion->horario_curso_id,
                'horario_str' => $ultimoHorario
                    ? (substr($ultimoHorario->hora_inicio, 0, 5) . ' - ' . substr($ultimoHorario->hora_fin, 0, 5))
                    : null,
                'tarifa_id' => $ultimaInscripcion->tarifa_id,
            ] : null,
            cursosActivos: $cursosActivos,
        );
    }
}
