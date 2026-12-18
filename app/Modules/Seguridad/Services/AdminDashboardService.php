<?php

namespace App\Modules\Seguridad\Services;

use App\Models\BeneficiarioTitular;
use App\Models\Credencial;
use App\Models\SocioTitular;

class AdminDashboardService
{
    public function obtenerResumenAdmin(): array
    {
        $hoy = today()->toDateString();

        $stats = [
            'total_socios'         => SocioTitular::count(),
            'total_beneficiarios'  => BeneficiarioTitular::where('estado_beneficiario', 'ACTIVO')->count(),
            'credenciales_activas' => Credencial::where('estado', 'ACTIVO')
                ->whereDate('fecha_vencimiento', '>=', $hoy)
                ->count(),
        ];

        $ultimosSocios = SocioTitular::with(['persona', 'gradoRel', 'armaRel'])
            ->latest('id')
            ->limit(6)
            ->get();

        return compact('stats', 'ultimosSocios');
    }
}
