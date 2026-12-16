<?php

namespace App\Modules\Seguridad\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Seguridad\Contracts\UsuarioRepositoryInterface;
use App\Modules\Seguridad\Http\Requests\GuardarUsuarioRequest;
use App\Modules\Seguridad\Services\UsuarioService;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class UsuarioController extends Controller
{
    public function __construct(
        protected UsuarioRepositoryInterface $usuarioRepo,
        protected UsuarioService $usuarioService
    ) {}

    public function index(): View
    {
        $usuarios = $this->usuarioRepo->listarTodos(15);
        return view('pages.usuarios.index', compact('usuarios'));
    }

    public function create($rol = 'USUARIO'): View
    {
        return view('pages.usuarios.create', compact('rol'));
    }

    public function store(GuardarUsuarioRequest $request): RedirectResponse
    {
        $this->usuarioService->registrarUsuario($request->validated());

        return redirect()->route('admin.dashboard')->with('success', "Usuario creado exitosamente con rol {$request->rol}.");
    }
}
