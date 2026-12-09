<?php

namespace App\Modules\Carnetizacion\Support;

use App\Models\Persona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Buscador unificado para Carnetización sobre las tablas personas,
 * socios_titulares y beneficiarios_titulares.
 */
final class BuscadorPersonas
{
    /**
     * @return Collection<int, array{persona: Persona, es: string, socio_id: int, beneficiario_id: ?int, estado: string, ancla: ?string}>
     */
    public function buscar(string $texto, int $limite = 30): Collection
    {
        $texto = trim((string) preg_replace('/\s+/', ' ', $texto));
        if (mb_strlen($texto) < 2) {
            return collect();
        }

        $personas = $this->consulta($texto)
            ->with([
                'socio.gradoRel',
                'beneficiario.parentescoRel',
                'beneficiario.socioTitular.persona',
                'beneficiario.socioTitular.gradoRel',
            ])
            ->orderBy('paterno')
            ->orderBy('materno')
            ->orderBy('nombres')
            ->limit($limite)
            ->get();

        return $personas->flatMap(fn (Persona $p) => $this->filas($p));
    }

    private function consulta(string $texto): Builder
    {
        $consulta = Persona::query()->where(fn ($q) => $q->whereHas('socio')->orWhereHas('beneficiario'));
        $compacto = strtoupper(str_replace(' ', '', $texto));

        if (preg_match('/^\d{3,}[A-Z]*$/', $compacto)) {
            $numero = preg_replace('/\D.*$/', '', $compacto);

            return $consulta->where(fn ($q) => $q
                ->where('ci', 'ilike', $numero.'%')
                ->orWhereHas('socio', fn ($sq) => $sq->where('codigo_cossmil', 'ilike', $compacto.'%')->orWhere('boleta_pago', 'ilike', $compacto.'%'))
                ->orWhereHas('beneficiario', fn ($bq) => $bq->where('codigo_cossmil', 'ilike', $compacto.'%')));
        }

        foreach (explode(' ', $texto) as $palabra) {
            $patron = '%'.addcslashes($palabra, '\\%_').'%';
            $consulta->where(fn ($q) => $q
                ->where('paterno', 'ilike', $patron)
                ->orWhere('materno', 'ilike', $patron)
                ->orWhere('nombres', 'ilike', $patron)
                ->orWhere('ci', 'ilike', $patron)
                ->orWhereHas('socio', fn ($sq) => $sq->where('codigo_cossmil', 'ilike', $patron))
                ->orWhereHas('beneficiario', fn ($bq) => $bq->where('codigo_cossmil', 'ilike', $patron)));
        }

        return $consulta;
    }

    private function filas(Persona $p): array
    {
        $filas = [];

        if ($p->socio) {
            $grado = $p->socio->gradoRel?->abreviatura ?: $p->socio->gradoRel?->nombre;
            $filas[] = [
                'persona' => $p,
                'es' => 'Socio'.($grado ? ' · '.$grado : ''),
                'socio_id' => $p->socio->id,
                'beneficiario_id' => null,
                'estado' => $p->socio->estado_socio ?? 'ACTIVO',
                'ancla' => null,
            ];
        }

        if ($p->beneficiario && $p->beneficiario->socioTitular) {
            $b = $p->beneficiario;
            $titular = $b->socioTitular->persona;
            $gradoTitular = $b->socioTitular->gradoRel?->abreviatura;
            $relacion = $b->parentescoRel?->nombre ?? 'Beneficiario';
            $filas[] = [
                'persona' => $p,
                'es' => $relacion.' de '.trim(($gradoTitular ? $gradoTitular.' ' : '').($titular?->paterno ?? '').' '.($titular?->materno ?? '')),
                'socio_id' => $b->socio_titular_id,
                'beneficiario_id' => $b->id,
                'estado' => $b->estado_beneficiario ?? 'ACTIVO',
                'ancla' => 'beneficiario-'.$b->id,
            ];
        }

        return $filas;
    }
}
