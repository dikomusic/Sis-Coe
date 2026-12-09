<?php

namespace App\Modules\Carnetizacion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Carnetizacion\Support\BuscadorPersonas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(Request $request, BuscadorPersonas $buscador): View
    {
        $q = trim((string) $request->query('q', ''));

        $conyugesDobles = DB::table('beneficiarios_titulares as b')
            ->join('parentescos as p', 'p.id', '=', 'b.parentesco_id')
            ->where(fn ($w) => $w->where('p.nombre', 'ilike', '%CONYUG%')->orWhere('p.nombre', 'ilike', '%ESPOS%'))
            ->where('b.estado_beneficiario', 'ACTIVO')
            ->select('b.socio_titular_id')
            ->groupBy('b.socio_titular_id')
            ->havingRaw('count(*) > 1')
            ->get()
            ->count();

        $totales = [
            'socios' => DB::table('socios_titulares')->count(),
            'socios_activos' => DB::table('socios_titulares')->where('estado_socio', 'ACTIVO')->count(),
            'beneficiarios_activos' => DB::table('beneficiarios_titulares')->where('estado_beneficiario', 'ACTIVO')->count(),
            'credenciales_activas' => DB::table('credenciales')->where('estado', 'ACTIVO')->count(),
            'conyuges_dobles' => $conyugesDobles,
        ];

        return view('carnetizacion.inicio', [
            'q' => $q,
            'resultados' => $q === '' ? null : $buscador->buscar($q),
            'totales' => $totales,
        ]);
    }
}
