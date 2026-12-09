@extends('carnetizacion.layouts.app')

@section('title', 'Usuarios')

@section('content')
<div class="cabecera">
    <div>
        <nav class="ruta" aria-label="Ruta"><a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <span>Usuarios</span></nav>
        <h1>Usuarios</h1>
    </div>
    <a href="{{ route('carnetizacion.usuarios.create') }}" class="btn btn-primario">Nuevo usuario</a>
</div>

<section class="tarjeta">
    <div class="tabla-scroll">
        <table class="tabla">
            <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col"><span class="sr-only">Editar</span></th></tr></thead>
            <tbody>
            @foreach ($usuarios as $u)
                <tr>
                    <td><strong>{{ $u->name }}</strong>@if ($u->is(auth()->user())) <span class="muted pequeno">(usted)</span>@endif</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ ucfirst(strtolower($u->rol)) }}</td>
                    <td class="acciones"><a href="{{ route('carnetizacion.usuarios.edit', $u) }}">Editar</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
