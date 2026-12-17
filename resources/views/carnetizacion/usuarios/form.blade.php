@extends('carnetizacion.layouts.app')

@php($nuevo = ! $usuario->exists)
@section('title', $nuevo ? 'Nuevo usuario' : 'Editar usuario')

@section('content')
<div class="angosto">
    <nav class="ruta" aria-label="Ruta"><a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <a href="{{ route('carnetizacion.usuarios.index') }}">Usuarios</a> / <span>{{ $nuevo ? 'Nuevo' : $usuario->name }}</span></nav>
    <h1>{{ $nuevo ? 'Nuevo usuario' : 'Editar a '.$usuario->name }}</h1>

    <form method="POST" action="{{ $nuevo ? route('carnetizacion.usuarios.store') : route('carnetizacion.usuarios.update', $usuario) }}" class="tarjeta" style="gap: 20px">
        @csrf
        @unless ($nuevo) @method('PUT') @endunless

        <div class="campos">
            <x-carnetizacion.campo name="name" label="Nombre completo" :value="$usuario->name" required autocomplete="off" />
            <x-carnetizacion.campo name="email" label="Correo electrónico" type="email" :value="$usuario->email" required autocomplete="off" />
        </div>

        <fieldset class="pila" style="gap: 10px">
            <legend>Rol</legend>
            @foreach (\App\Modules\Carnetizacion\Http\Controllers\Administracion\UsuarioController::ROLES as $rol => $descripcion)
                <label class="opcion">
                    <input type="radio" name="rol" value="{{ $rol }}" @checked(old('rol', $usuario->rol) === $rol) required>
                    <span><strong>{{ ucfirst(strtolower($rol)) }}</strong><span class="muted pequeno">{{ $descripcion }}</span></span>
                </label>
            @endforeach
            @error('rol') <span class="error">{{ $message }}</span> @enderror
        </fieldset>

        <fieldset class="pila separador" style="gap: 16px">
            <legend>{{ $nuevo ? 'Contraseña' : 'Cambiar contraseña' }}</legend>
            <div class="campos">
                <x-carnetizacion.campo name="password" label="Contraseña" type="password" :required="$nuevo" autocomplete="new-password"
                    :ayuda="$nuevo ? 'Al menos 8 caracteres, con letras y números.' : 'Déjela vacía para no cambiarla.'" />
                <x-carnetizacion.campo name="password_confirmation" label="Repita la contraseña" type="password" autocomplete="new-password" />
            </div>
        </fieldset>

        <div class="fila separador">
            <button type="submit" class="btn btn-primario">{{ $nuevo ? 'Crear usuario' : 'Guardar cambios' }}</button>
            <a href="{{ route('carnetizacion.usuarios.index') }}" class="btn">Cancelar</a>
        </div>
    </form>
</div>
@endsection
