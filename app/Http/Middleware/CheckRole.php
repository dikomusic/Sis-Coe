<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        if (! $request->user()->estaVigente()) {
            $fechaExp = $request->user()->acceso_hasta?->format('d/m/Y H:i') ?? '';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => "Tu acceso al sistema expiró el {$fechaExp}. Comunícate con el Supervisor de Guardia.",
            ]);
        }

        if (! in_array($request->user()->rol, $roles)) {
            return redirect('/home')->with('error', 'No tienes permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}