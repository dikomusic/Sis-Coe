@extends('carnetizacion.layouts.app')

@section('title', 'Socios')

@section('content')
<div class="cabecera">
    <div>
        <nav class="ruta" aria-label="Ruta"><a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <span>Socios</span></nav>
        <h1>Socios Titulares</h1>
    </div>
    @can('carnetizacion-editar')
        <a href="{{ route('carnetizacion.socios.create') }}" class="btn btn-primario">Nuevo socio</a>
    @endcan
</div>

<form method="GET" action="{{ route('carnetizacion.socios.index') }}" class="tarjeta" role="search">
    <div class="campos" style="align-items: end">
        <div class="campo ancho" style="grid-column: span 2">
            <label for="q">Nombre, CI, COSSMIL o Boleta</label>
            <input id="q" name="q" type="search" value="{{ $q }}">
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach (\App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::ESTADOS_SOCIO as $e)
                    <option value="{{ $e }}" @selected(request('estado') === $e)>{{ ucfirst(strtolower($e)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="filtro">Mostrar</label>
            <select id="filtro" name="filtro">
                <option value="">Todos los socios</option>
                <option value="conyuges" @selected($filtro === 'conyuges')>Con dos cónyuges activos</option>
                <option value="hijos25" @selected($filtro === 'hijos25')>Con hijos ≥ 25 años activos</option>
            </select>
        </div>
        <div class="fila">
            <button type="submit" class="btn btn-oscuro">Filtrar</button>
            @if ($q !== '' || request('estado') || $filtro)
                <a href="{{ route('carnetizacion.socios.index') }}">Quitar filtros</a>
            @endif
        </div>
    </div>
</form>

<section class="tarjeta">
    @if ($socios->isEmpty())
        <p class="muted" style="margin: 0">No hay socios que coincidan.</p>
    @else
        <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr><th scope="col">Socio</th><th scope="col">CI</th><th scope="col">COSSMIL</th><th scope="col">Beneficiarios activos</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Abrir</span></th></tr></thead>
                <tbody>
                @foreach ($socios as $s)
                    @php($grado = $s->gradoRel?->abreviatura ?: $s->gradoRel?->nombre)
                    <tr>
                        <td><strong>{{ $grado ? $grado.' ' : '' }}{{ $s->persona?->nombre_completo }}</strong></td>
                        <td class="num">{{ $s->persona?->ci ? $s->persona->ci_completo : '—' }}</td>
                        <td class="num">{{ $s->codigo_cossmil ?? '—' }}</td>
                        <td class="num">{{ $s->activos_count }}</td>
                        <td class="fila" style="gap: 6px">
                            <x-carnetizacion.estado :valor="$s->estado_socio" />
                        </td>
                        <td class="acciones"><a href="{{ route('carnetizacion.socios.show', $s) }}">Ver expediente</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <x-carnetizacion.paginacion :paginador="$socios" />
    @endif
</section>
@endsection
