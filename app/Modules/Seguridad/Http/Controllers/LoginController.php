<?php

namespace App\Modules\Seguridad\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('pages.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            $user = Auth::user();

            if (! $user->estaVigente()) {
                $fechaExp = $user->acceso_hasta?->format('d/m/Y H:i') ?? '';
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => "Tu acceso temporal expiró el {$fechaExp}. Tu cuenta sigue registrada pero sin acceso; solicita ampliación al Supervisor de Guardia.",
                ])->onlyInput('email');
            }

            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            } elseif ($user->isCajero()) {
                return redirect()->route('cajas.index');
            } elseif ($user->isSupervisorGuardia()) {
                return redirect()->route('guardia.index');
            } elseif ($user->isSecretaria()) {
                return redirect()->route('guardia.eventos.index');
            } elseif ($user->isGuardiaSalonero()) {
                return redirect()->route('guardia.novedades');
            } elseif ($user->isGuardia()) {
                return redirect()->route('guardia.control');
            } elseif ($user->isUsuario()) {
                return redirect()->route('usuario.dashboard');
            } elseif ($user->isInvitado()) {
                return redirect()->route('consultas.index');
            }

            return redirect()->route('home');
        }

        return back()->withErrors([
            'email' => 'Las credenciales ingresadas son incorrectas.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
