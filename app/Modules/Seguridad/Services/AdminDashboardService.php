<?php

namespace App\Modules\Seguridad\Services;

use App\Models\BeneficiarioTitular;
use App\Models\ComprobanteDetalle;
use App\Models\ComprobantePago;
use App\Models\Credencial;
use App\Models\Inscripcion;
use App\Models\SocioTitular;
use Illuminate\Support\Facades\Cache;

class AdminDashboardService
{
    public function obtenerResumenAdmin(): array
    {
        $hoy = now()->toDateString();

        $stats = Cache::remember('admin_dashboard_stats', 45, function () use ($hoy) {
            return [
                'total_socios'         => SocioTitular::count(),
                'total_beneficiarios'  => BeneficiarioTitular::count(),
                'recaudacion_hoy'      => (float) (ComprobantePago::whereDate('fecha_pago', $hoy)->where('estado', 'EMITIDO')->sum('total_cobrado') ?? 0),
                'credenciales_activas' => Credencial::where('estado', 'activo')->count(),
                'inscripciones_hoy'    => Inscripcion::whereDate('created_at', $hoy)->where('estado', '!=', 'ANULADA')->count(),
            ];
        });

        $ultimosSocios = SocioTitular::with(['persona', 'gradoMilitar'])->latest('id')->limit(5)->get();

        $ultimosPagos = ComprobanteDetalle::with([
            'comprobante',
            'inscripcion.persona',
            'inscripcion.horarioCurso.disciplina',
        ])
            ->whereHas('comprobante', fn($q) => $q->where('estado', 'EMITIDO'))
            ->latest('id')
            ->limit(5)
            ->get();

        return compact('stats', 'ultimosSocios', 'ultimosPagos');
    }
}
