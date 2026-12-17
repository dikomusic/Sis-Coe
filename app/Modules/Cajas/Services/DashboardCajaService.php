<?php

namespace App\Modules\Cajas\Services;

use App\Models\ComprobantePago;
use App\Models\HorarioCurso;
use App\Models\Inscripcion;
use Illuminate\Support\Collection;

class DashboardCajaService
{
    public function obtenerResumenOperativo(string $cajeroNombre): array
    {
        $hoy = now()->toDateString();
        $enTresDias = now()->addDays(3)->toDateString();

        // 1. Arqueo rápido de hoy (excluye anulados de los montos)
        $arqueoRow = ComprobantePago::whereDate('fecha_pago', $hoy)
            ->selectRaw("
                COUNT(*) FILTER (WHERE estado = 'EMITIDO') AS emitidos_hoy,
                COUNT(*) FILTER (WHERE estado = 'ANULADO') AS anulados_hoy,
                COUNT(*) FILTER (WHERE estado = 'EMITIDO' AND tipo_comprobante = 'EXONERADO') AS exonerados_hoy,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO'), 0) AS total_hoy,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO' AND tipo_comprobante = 'FACTURA_EXTERNA'), 0) AS facturado_hoy,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO' AND tipo_comprobante = 'RECIBO_INTERNO'), 0) AS recibos_hoy
            ")
            ->first();

        $arqueoHoy = [
            'total_hoy'      => (float) ($arqueoRow->total_hoy ?? 0),
            'facturado_hoy'  => (float) ($arqueoRow->facturado_hoy ?? 0),
            'recibos_hoy'    => (float) ($arqueoRow->recibos_hoy ?? 0),
            'emitidos_hoy'   => (int) ($arqueoRow->emitidos_hoy ?? 0),
            'anulados_hoy'   => (int) ($arqueoRow->anulados_hoy ?? 0),
            'exonerados_hoy' => (int) ($arqueoRow->exonerados_hoy ?? 0),
            'cajero_nombre'  => $cajeroNombre,
            'fecha_hoy'      => $hoy,
        ];

        // 2. Temporada activa y alertas reales de cupo (excluyendo acceso libre)
        $temporadaActiva = HorarioCurso::where('activo', true)->value('temporada') ?? 'REGULAR';

        $horariosConCupo = HorarioCurso::where('activo', true)
            ->where('dias_resumen', '!=', 'HORARIO LIBRE')
            ->with(['disciplina:id,nombre', 'instructores.persona:id,nombres,paterno,materno'])
            ->withCount('inscripcionesActivas')
            ->get();

        $totalTurnosControlados = $horariosConCupo->count();

        $turnosCriticos = $horariosConCupo
            ->map(function (HorarioCurso $h) {
                $capacidad = (int) ($h->capacidad_maxima ?? 12);
                $ocupados = (int) ($h->inscripciones_activas_count ?? 0);
                $disponibles = max(0, $capacidad - $ocupados);

                return [
                    'id'            => $h->id,
                    'disciplina'    => $h->disciplina?->nombre ?? 'CURSO',
                    'rango_horario' => substr((string) $h->hora_inicio, 0, 5) . ' - ' . substr((string) $h->hora_fin, 0, 5),
                    'dias'          => $h->dias_resumen,
                    'instructor'    => $h->nombre_instructores,
                    'capacidad'     => $capacidad,
                    'ocupados'      => $ocupados,
                    'disponibles'   => $disponibles,
                    'estado_cupo'   => $disponibles <= 0 ? 'AGOTADO' : 'CRITICO',
                ];
            })
            ->filter(fn(array $item) => $item['disponibles'] <= 3)
            ->sortBy('disponibles')
            ->values();

        // 3. Últimos 8 comprobantes de hoy (1:N)
        $ultimosComprobantesHoy = ComprobantePago::whereDate('fecha_pago', $hoy)
            ->with([
                'cajero:id,name',
                'detalles.inscripcion.persona:id,nombres,paterno,materno,ci,tipo_persona',
                'detalles.inscripcion.horarioCurso.disciplina:id,nombre',
                'detalles.inscripcion.tarjeta:id,inscripcion_id,codigo_tarjeta',
            ])
            ->orderByDesc('fecha_pago')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        // 4. Tarjetas activas próximas a vencer (hoy .. +3 días) para ofrecer renovación
        $tarjetasPorVencer = Inscripcion::where('estado', 'ACTIVA')
            ->whereBetween('fecha_fin', [$hoy, $enTresDias])
            ->with([
                'persona:id,nombres,paterno,materno,ci,tipo_persona',
                'horarioCurso.disciplina:id,nombre',
            ])
            ->orderBy('fecha_fin')
            ->limit(6)
            ->get();

        return [
            'arqueoHoy'              => $arqueoHoy,
            'temporadaActiva'        => $temporadaActiva,
            'totalTurnosControlados' => $totalTurnosControlados,
            'turnosCriticos'         => $turnosCriticos,
            'ultimosComprobantesHoy' => $ultimosComprobantesHoy,
            'tarjetasPorVencer'      => $tarjetasPorVencer,
        ];
    }
}
