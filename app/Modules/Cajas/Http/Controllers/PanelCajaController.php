<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Services\DashboardCajaService;
use Illuminate\View\View;

class PanelCajaController extends Controller
{
    public function __construct(
        protected DashboardCajaService $dashboardCajaService
    ) {}

    public function index(): View
    {
        $cajeroNombre = auth()->user()->name ?? 'Cajero COE';

        return view('pages.cajas.dashboard', $this->dashboardCajaService->obtenerResumenOperativo($cajeroNombre));
    }
}
