<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GuardiaCronogramaEvento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventosCoeController extends Controller
{
    public function index(Request $request): View
    {
        $fecha = trim((string) $request->get('fecha', now()->toDateString()));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = now()->toDateString();
        }

        $cronograma = GuardiaCronogramaEvento::whereDate('fecha', $fecha)->first();
        $plantilla = GuardiaCronogramaEvento::plantillaPorDefecto();

        $salones = $cronograma && !empty($cronograma->salones)
            ? $cronograma->salones
            : $plantilla['salones'];

        $otrasAreas = $cronograma && !empty($cronograma->otras_areas)
            ? $cronograma->otras_areas
            : $plantilla['otras_areas'];

        $observaciones = $cronograma?->observaciones ?? '';

        $cronogramasRecientes = GuardiaCronogramaEvento::with('usuario')
            ->orderByDesc('fecha')
            ->limit(15)
            ->get();

        return view('pages.guardia.eventos', compact(
            'fecha',
            'cronograma',
            'salones',
            'otrasAreas',
            'observaciones',
            'cronogramasRecientes'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fecha' => 'required|date',
            'salones' => 'required|array|min:1',
            'salones.*.nombre' => 'required|string|max:120',
            'salones.*.estado' => 'required|string|max:250',
            'otras_areas' => 'nullable|array',
            'otras_areas.*.nombre' => 'required|string|max:120',
            'otras_areas.*.estado' => 'required|string|max:250',
            'observaciones' => 'nullable|string|max:1000',
        ]);

        $salonesLimpios = collect($data['salones'])->map(fn ($s) => [
            'nombre' => trim((string) $s['nombre']),
            'estado' => trim((string) $s['estado']),
        ])->values()->all();

        $otrasLimpias = collect($data['otras_areas'] ?? [])->map(fn ($a) => [
            'nombre' => trim((string) $a['nombre']),
            'estado' => trim((string) $a['estado']),
        ])->values()->all();

        GuardiaCronogramaEvento::updateOrCreate(
            ['fecha' => $data['fecha']],
            [
                'salones' => $salonesLimpios,
                'otras_areas' => $otrasLimpias,
                'observaciones' => !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
                'user_id' => auth()->id(),
            ]
        );

        return redirect()
            ->route('guardia.eventos.index', ['fecha' => $data['fecha']])
            ->with('guardia_toast', "Cronograma de eventos del {$data['fecha']} guardado correctamente. Ya se carga automáticamente en el reporte de relevo.");
    }
}
