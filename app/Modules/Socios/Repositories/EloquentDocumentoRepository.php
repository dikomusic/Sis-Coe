<?php

namespace App\Modules\Socios\Repositories;

use App\Modules\Socios\Contracts\DocumentoRepositoryInterface;
use App\Models\BeneficiarioTitular;
use App\Models\DocumentoRespaldo;
use App\Models\SocioTitular;
use Illuminate\Support\Collection;

class EloquentDocumentoRepository implements DocumentoRepositoryInterface
{
    public function listarPorEntidad(string $tipo, int $id): Collection
    {
        $personaId = $this->resolverPersonaId($tipo, $id);
        if (!$personaId) {
            return collect();
        }

        return DocumentoRespaldo::where('persona_id', $personaId)->latest()->get();
    }

    public function buscarPorId(int $id): ?DocumentoRespaldo
    {
        return DocumentoRespaldo::find($id);
    }

    public function crear(array $datos): DocumentoRespaldo
    {
        if (empty($datos['persona_id'])) {
            if (!empty($datos['id_titular'])) {
                $datos['persona_id'] = SocioTitular::where('id', $datos['id_titular'])->value('persona_id');
            } elseif (!empty($datos['id_beneficiario'])) {
                $datos['persona_id'] = BeneficiarioTitular::where('id', $datos['id_beneficiario'])->value('persona_id');
            }
        }

        return DocumentoRespaldo::create([
            'persona_id' => $datos['persona_id'],
            'tipo_documento' => strtoupper($datos['tipo_documento'] ?? 'OTRO') === 'COSSMI' ? 'COSSMIL' : strtoupper($datos['tipo_documento'] ?? 'OTRO'),
            'ruta_archivo' => $datos['ruta_archivo'] ?? $datos['archivo'],
            'descripcion' => $datos['descripcion'] ?? null,
            'creado_por' => $datos['creado_por'] ?? auth()->id(),
        ]);
    }

    public function actualizar(int $id, array $datos): DocumentoRespaldo
    {
        $doc = DocumentoRespaldo::findOrFail($id);
        $payload = [];
        if (isset($datos['tipo_documento'])) {
            $tipo = strtoupper($datos['tipo_documento']);
            $payload['tipo_documento'] = $tipo === 'COSSMI' ? 'COSSMIL' : $tipo;
        }
        if (isset($datos['ruta_archivo']) || isset($datos['archivo'])) {
            $payload['ruta_archivo'] = $datos['ruta_archivo'] ?? $datos['archivo'];
        }
        if (array_key_exists('descripcion', $datos)) {
            $payload['descripcion'] = $datos['descripcion'];
        }
        $doc->update($payload);
        return $doc;
    }

    public function eliminar(int $id): bool
    {
        $doc = DocumentoRespaldo::findOrFail($id);
        return (bool) $doc->delete();
    }

    private function resolverPersonaId(string $tipo, int $id): ?int
    {
        if (in_array(strtolower($tipo), ['socio', 'titular'], true)) {
            return SocioTitular::where('id', $id)->value('persona_id');
        }
        if (strtolower($tipo) === 'persona') {
            return $id;
        }
        return BeneficiarioTitular::where('id', $id)->value('persona_id');
    }
}
