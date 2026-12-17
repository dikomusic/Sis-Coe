<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Administracion;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public const ROLES = [
        'ADMIN' => 'Administra usuarios, registra socios/beneficiarios y emite credenciales.',
        'USUARIO' => 'Registra socios, beneficiarios, bajas y emite/imprime credenciales.',
        'INVITADO' => 'Solo consulta: busca y revisa expedientes.',
    ];

    public function index(): View
    {
        return view('carnetizacion.usuarios.index', [
            'usuarios' => User::whereIn('rol', array_keys(self::ROLES))->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('carnetizacion.usuarios.form', [
            'usuario' => new User(['rol' => 'USUARIO']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas(null), [], $this->atributos());

        User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'rol' => $datos['rol'],
            'password' => Hash::make($datos['password']),
        ]);

        return redirect()->route('carnetizacion.usuarios.index')
            ->with('exito', "Usuario {$datos['email']} creado.");
    }

    public function edit(User $usuario): View
    {
        return view('carnetizacion.usuarios.form', compact('usuario'));
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $datos = $request->validate($this->reglas($usuario), [], $this->atributos());

        if ($usuario->is($request->user()) && $datos['rol'] !== 'ADMIN') {
            return back()->withInput()->with('error', 'No puede quitarse a sí mismo el rol de administrador.');
        }

        $payload = [
            'name' => $datos['name'],
            'email' => $datos['email'],
            'rol' => $datos['rol'],
        ];

        if (! empty($datos['password'])) {
            $payload['password'] = Hash::make($datos['password']);
        }

        $usuario->update($payload);

        return redirect()->route('carnetizacion.usuarios.index')
            ->with('exito', "Usuario {$usuario->email} actualizado.");
    }

    private function reglas(?User $usuario): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario?->id)],
            'rol' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => [$usuario ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    private function atributos(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'rol' => 'rol',
            'password' => 'contraseña',
        ];
    }
}
