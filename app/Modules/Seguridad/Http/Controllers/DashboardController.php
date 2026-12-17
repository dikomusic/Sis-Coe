<?php

namespace App\Modules\Seguridad\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Seguridad\Services\AdminDashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected AdminDashboardService $adminDashboardService
    ) {}

    public function admin(): View
    {
        return view('pages.dashboard.admin', $this->adminDashboardService->obtenerResumenAdmin());
    }

    public function usuario(): View
    {
        return view('pages.dashboard.usuario');
    }

    public function invitado(): View
    {
        return view('pages.dashboard.invitado');
    }
}
