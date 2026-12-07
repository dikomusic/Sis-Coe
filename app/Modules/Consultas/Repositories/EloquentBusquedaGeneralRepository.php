<?php

namespace App\Modules\Consultas\Repositories;

use App\Modules\Consultas\Contracts\BusquedaGeneralRepositoryInterface;
use App\Models\Credencial;
use App\Models\SocioTitular;
use App\Models\BeneficiarioTitular;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentBusquedaGeneralRepository implements BusquedaGeneralRepositoryInterface
{
    public function buscarCredencialPorId(int|string $codigo): ?Credencial
    {
        return Credencial::with('persona')->where('id', $codigo)->latest('fecha_emision')->first();
    }

    public function buscarSociosPorTexto(string $texto, int $porPagina = 15): LengthAwarePaginator
    {
        return SocioTitular::with(['persona', 'gradoRel'])->where(function ($query) use ($texto) {
            $query->where('boleta_pago', 'ilike', "%{$texto}%")
                ->orWhere('codigo_cossmil', 'ilike', "%{$texto}%")
                ->orWhereHas('persona', function ($pq) use ($texto) {
                    $pq->where('ci', 'ilike', "%{$texto}%")
                       ->orWhereRaw("CONCAT_WS(' ', nombres, paterno, materno) ILIKE ?", ["%{$texto}%"])
                       ->orWhereRaw("CONCAT_WS(' ', paterno, materno, nombres) ILIKE ?", ["%{$texto}%"]);
                });
        })->paginate($porPagina);
    }

    public function buscarBeneficiariosPorTexto(string $texto, int $porPagina = 15): LengthAwarePaginator
    {
        return BeneficiarioTitular::with(['persona', 'parentescoRel', 'socioTitular.persona'])
            ->whereHas('persona', function ($pq) use ($texto) {
                $pq->where('ci', 'ilike', "%{$texto}%")
                   ->orWhereRaw("CONCAT_WS(' ', nombres, paterno, materno) ILIKE ?", ["%{$texto}%"])
                   ->orWhereRaw("CONCAT_WS(' ', paterno, materno, nombres) ILIKE ?", ["%{$texto}%"]);
            })->paginate($porPagina);
    }

    public function obtenerDetalleEntidad(string $tipo, int $id): array
    {
        $tipoNormalizado = strtolower($tipo);
        if ($tipoNormalizado === 'socio' || $tipoNormalizado === 'titular') {
            $entidad = SocioTitular::with(['persona', 'gradoRel', 'armaRel', 'destinoRel'])->find($id);
        } else {
            $entidad = BeneficiarioTitular::with(['persona', 'parentescoRel', 'socioTitular.persona'])->find($id);
        }

        $credencial = $entidad && $entidad->persona_id
            ? Credencial::where('persona_id', $entidad->persona_id)->latest('fecha_emision')->first()
            : null;

        return [
            'entidad' => $entidad,
            'credencial' => $credencial,
        ];
    }
}
