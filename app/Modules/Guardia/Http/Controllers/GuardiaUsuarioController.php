<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GuardiaTurno;
use App\Models\User;
use App\Modules\Seguridad\Services\UsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuardiaUsuarioController extends Controller
{
    public function __construct(
        protected UsuarioService $usuarioService
    ) {}

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->get('q', ''));

        $query = User::with('guardiaTurno')
            ->whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO']);

        if ($busqueda !== '') {
            $query->where(function ($sub) use ($busqueda) {
                $sub->where('name', 'ilike', "%{$busqueda}%")
                    ->orWhere('email', 'ilike', "%{$busqueda}%");
            });
        }

        $guardias = $query->orderBy('name')->get();
        $turnos = GuardiaTurno::orderBy('orden')->get();

        return view('pages.guardia.usuarios', compact('guardias', 'turnos', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'rol' => 'nullable|in:GUARDIA,GUARDIA_SALONERO',
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
        ]);

        $rol = $request->input('rol', 'GUARDIA');
        $turnoCodigo = $rol === 'GUARDIA' ? ($request->input('turno_codigo') ?: '') : '';

        $user = $this->usuarioService->registrarUsuario([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'rol' => $rol,
        ], $turnoCodigo);

        return redirect()
            ->route('guardia.usuarios.index')
            ->with('guardia_toast', "Guardia {$user->name} creado correctamente");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $guardia = User::whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO'])->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($guardia->id)],
            'rol' => 'nullable|in:GUARDIA,GUARDIA_SALONERO',
            'password' => 'nullable|min:6|confirmed',
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
        ]);

        $rol = $request->input('rol', $guardia->rol);
        $turnoCodigo = $rol === 'GUARDIA' ? ($request->input('turno_codigo') ?? '') : '';

        $this->usuarioService->actualizarUsuario(
            $guardia->id,
            [
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'rol' => $rol,
                'password' => $request->input('password'),
            ],
            $turnoCodigo
        );

        return redirect()
            ->route('guardia.usuarios.index')
            ->with('guardia_toast', "Guardia {$request->input('name')} actualizado correctamente");
    }

    public function asignarTurno(Request $request, int $id): RedirectResponse
    {
        $guardia = User::where('rol', 'GUARDIA')->findOrFail($id);

        $request->validate([
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
        ]);

        $this->usuarioService->asignarTurnoGuardia($guardia->id, $request->input('turno_codigo') ?? '');

        return redirect()
            ->route('guardia.usuarios.index')
            ->with('guardia_toast', "Turno de {$guardia->name} actualizado");
    }

    public function destroy(int $id): RedirectResponse
    {
        $guardia = User::whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO'])->findOrFail($id);
        $nombre = $guardia->name;
        $this->usuarioService->eliminarUsuario($guardia->id);

        return redirect()
            ->route('guardia.usuarios.index')
            ->with('guardia_toast', "Guardia {$nombre} eliminado correctamente");
    }
}
