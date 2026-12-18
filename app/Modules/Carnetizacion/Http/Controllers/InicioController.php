<?php

namespace App\Modules\Carnetizacion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Carnetizacion\Support\BuscadorPersonas;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(Request $request, BuscadorPersonas $buscador): View
    {
        $q = trim((string) $request->query('q', ''));
        $hoy = today()->toDateString();
        $en30Dias = today()->addDays(30)->toDateString();
        $fechaCorte25 = today()->subYears(CatalogosCarnetizacion::EDAD_LIMITE_HIJOS)->toDateString();

        // Consolidar todos los KPIs en 1 sola consulta agregada de subconsultas (cero carga de filas en PHP)
        $resumen = DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM socios_titulares) AS socios,
                (SELECT COUNT(*) FROM socios_titulares WHERE estado_socio = 'ACTIVO') AS socios_activos,
                (SELECT COUNT(*) FROM beneficiarios_titulares WHERE estado_beneficiario = 'ACTIVO') AS beneficiarios_activos,
                (SELECT COUNT(*) FROM credenciales WHERE estado = 'ACTIVO' AND fecha_vencimiento >= ?) AS credenciales_activas,
                (SELECT COUNT(*) FROM credenciales WHERE estado = 'ACTIVO' AND fecha_vencimiento <= ?) AS credenciales_alerta,
                (SELECT COUNT(*) FROM (
                    SELECT b.socio_titular_id
                    FROM beneficiarios_titulares b
                    JOIN parentescos p ON p.id = b.parentesco_id
                    WHERE b.estado_beneficiario = 'ACTIVO'
                      AND (p.nombre ILIKE '%CONYUG%' OR p.nombre ILIKE '%ESPOS%')
                    GROUP BY b.socio_titular_id
                    HAVING COUNT(*) > 1
                ) sub_conyuges) AS conyuges_dobles,
                (SELECT COUNT(DISTINCT b.socio_titular_id)
                    FROM beneficiarios_titulares b
                    JOIN parentescos p ON p.id = b.parentesco_id
                    JOIN personas per ON per.id = b.persona_id
                    WHERE b.estado_beneficiario = 'ACTIVO'
                      AND (p.aplica_limite_edad = true OR p.nombre ILIKE '%HIJ%')
                      AND per.fecha_nacimiento IS NOT NULL
                      AND per.fecha_nacimiento <= ?
                ) AS hijos_mayores_25
        ", [$hoy, $en30Dias, $fechaCorte25]);

        $totales = [
            'socios' => (int) ($resumen->socios ?? 0),
            'socios_activos' => (int) ($resumen->socios_activos ?? 0),
            'beneficiarios_activos' => (int) ($resumen->beneficiarios_activos ?? 0),
            'credenciales_activas' => (int) ($resumen->credenciales_activas ?? 0),
            'credenciales_alerta' => (int) ($resumen->credenciales_alerta ?? 0),
            'conyuges_dobles' => (int) ($resumen->conyuges_dobles ?? 0),
            'hijos_mayores_25' => (int) ($resumen->hijos_mayores_25 ?? 0),
        ];

        return view('carnetizacion.inicio', [
            'q' => $q,
            'resultados' => $q === '' ? null : $buscador->buscar($q),
            'totales' => $totales,
        ]);
    }
}
