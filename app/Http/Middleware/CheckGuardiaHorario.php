<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckGuardiaHorario
{
    /**
     * Bloquea operaciones de escritura cuando el guardia está fuera de su horario de turno.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $estado = $user->estadoHorarioGuardia();
        if (!($estado['en_horario'] ?? true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $estado['mensaje'] ?? 'Fuera de horario de turno.',
                ], 403);
            }

            return back()->with('guardia_error', $estado['mensaje'] ?? 'Fuera de horario de turno.');
        }

        return $next($request);
    }
}
