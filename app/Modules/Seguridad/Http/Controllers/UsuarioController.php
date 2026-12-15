<?php

namespace App\Modules\Seguridad\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GuardiaTurno;
use App\Models\User;
use App\Modules\Seguridad\Contracts\UsuarioRepositoryInterface;
use App\Modules\Seguridad\Services\UsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function __construct(
        protected UsuarioRepositoryInterface $usuarioRepo,
        protected UsuarioService $usuarioService
    ) {}

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->get('q', ''));
        $rolFiltro = strtoupper(trim((string) $request->get('rol', 'TODOS')));
        $usuarios = $this->usuarioRepo->listarFiltrados($busqueda, $rolFiltro, 20);
        $turnos = $this->obtenerTurnosDisponibles();

        return view('pages.usuarios.index', compact('usuarios', 'busqueda', 'rolFiltro', 'turnos'));
    }

    public function create(string $rol = 'USUARIO'): View
    {
        $turnos = $this->obtenerTurnosDisponibles();

        return view('pages.usuarios.create', compact('rol', 'turnos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'rol' => 'required|in:ADMIN,CAJERO,CAJAS,USUARIO,INVITADO,GUARDIA,GUARDIA_SALONERO,SUPERVISOR_GUARDIA',
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
        ]);

        $turnoCodigo = $request->rol === 'GUARDIA' ? ($request->input('turno_codigo') ?: '') : null;

        $this->usuarioService->registrarUsuario($request->only(['name', 'email', 'password', 'rol']), $turnoCodigo);

        return redirect()->route('usuarios.index')->with('success', "Usuario {$request->name} creado exitosamente con rol {$request->rol}.");
    }

    public function edit(int $id): View
    {
        $usuario = User::with('guardiaTurno')->findOrFail($id);
        $turnos = $this->obtenerTurnosDisponibles();

        return view('pages.usuarios.edit', compact('usuario', 'turnos'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $usuario = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($usuario->id)],
            'rol' => 'required|in:ADMIN,CAJERO,CAJAS,USUARIO,INVITADO,GUARDIA,GUARDIA_SALONERO,SUPERVISOR_GUARDIA',
            'password' => 'nullable|min:6|confirmed',
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
        ]);

        if ((int) $usuario->id === (int) auth()->id() && $request->rol !== 'ADMIN') {
            return back()->withInput()->with('error', 'No puede quitarse a sí mismo el rol de administrador.');
        }

        $turnoCodigo = $request->rol === 'GUARDIA' ? ($request->input('turno_codigo') ?? '') : '';

        $this->usuarioService->actualizarUsuario(
            $usuario->id,
            $request->only(['name', 'email', 'rol', 'password']),
            $turnoCodigo
        );

        return redirect()->route('usuarios.index')->with('success', "Usuario {$request->name} actualizado correctamente.");
    }

    public function actualizarTurno(Request $request, int $id): RedirectResponse
    {
        $usuario = User::findOrFail($id);
        if ($usuario->rol !== 'GUARDIA') {
            return back()->with('error', 'Solo se puede asignar turno de guardia a usuarios con rol GUARDIA.');
        }

        $request->validate([
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
        ]);

        $this->usuarioService->asignarTurnoGuardia($usuario->id, $request->input('turno_codigo') ?? '');

        return back()->with('success', "Turno de {$usuario->name} actualizado correctamente.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $usuario = User::findOrFail($id);

        if ((int) $usuario->id === (int) auth()->id()) {
            return back()->with('error', 'No puede eliminar su propio usuario administrador.');
        }

        $nombre = $usuario->name;
        $this->usuarioService->eliminarUsuario($usuario->id);

        return redirect()->route('usuarios.index')->with('success', "Usuario {$nombre} eliminado correctamente.");
    }

    protected function obtenerTurnosDisponibles(): Collection
    {
        if (!Schema::hasTable('guardia_turnos')) {
            return collect();
        }

        UsuarioService::asegurarTurnosBase();

        return GuardiaTurno::orderBy('orden')->get();
    }
}
