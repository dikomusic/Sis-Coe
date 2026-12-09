@extends('carnetizacion.layouts.app')

@section('title', 'Inicio')

@section('content')
<div class="cabecera">
    <div>
        <span class="muted">{{ ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM')) }}</span>
        <h1>¿A quién busca?</h1>
    </div>
</div>

<section class="tarjeta" aria-label="Búsqueda">
    <form method="GET" action="{{ route('carnetizacion.inicio') }}" role="search" class="pila">
        <label for="q" class="etiqueta">Carnet, nombre o código COSSMIL — de socios y de beneficiarios</label>
        <div class="buscador">
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Ej.: 3551825, Quispe Mamani, 905514QEC" autocomplete="off" @if ($q === '') autofocus @endif>
            <button type="submit" class="btn btn-oscuro">Buscar</button>
            @can('carnetizacion-editar')
                <a href="{{ route('carnetizacion.socios.create') }}" class="btn btn-primario">Nuevo socio</a>
            @endcan
        </div>
    </form>

    @if ($resultados !== null)
        @if ($resultados->isEmpty())
            <p class="muted" style="margin: 0">Nadie coincide con “{{ $q }}”. Revise el número o busque por apellido.</p>
        @else
            <div class="tabla-scroll">
                <table class="tabla">
                    <caption class="sr-only">Resultados para {{ $q }}</caption>
                    <thead><tr><th scope="col">Persona</th><th scope="col">CI</th><th scope="col">Es</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Abrir</span></th></tr></thead>
                    <tbody>
                    @foreach ($resultados as $r)
                        <tr>
                            <td><strong>{{ $r['persona']->nombre_completo }}</strong></td>
                            <td class="num">{{ $r['persona']->ci ? $r['persona']->ci_completo : '—' }}</td>
                            <td class="muted">{{ $r['es'] }}</td>
                            <td class="fila" style="gap: 6px">
                                <x-carnetizacion.estado :valor="$r['estado']" />
                            </td>
                            <td class="acciones"><a href="{{ route('carnetizacion.socios.show', $r['socio_id']) }}{{ $r['ancla'] ? '#'.$r['ancla'] : '' }}">Ver expediente</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($resultados->count() >= 30)
                <p class="ayuda" style="margin: 0">Se muestran los primeros resultados. Agregue otro apellido o el nombre para afinar.</p>
            @endif
        @endif
    @endif
</section>

<section class="pila" aria-labelledby="titulo-resumen" style="gap: 16px">
    <h2 id="titulo-resumen" class="titulo-seccion">Resumen de Carnetización</h2>
    <div class="grid-auto" style="--min: 240px">
        <a href="{{ route('carnetizacion.socios.index') }}" class="tarjeta oscura dato-grande">
            <span class="numero">{{ number_format($totales['socios'], 0, ',', '.') }}</span>
            <strong>Socios registrados</strong>
            <span class="muted pequeno">{{ number_format($totales['socios_activos'], 0, ',', '.') }} activos · {{ number_format($totales['beneficiarios_activos'], 0, ',', '.') }} beneficiarios activos</span>
        </a>
        @can('carnetizacion-editar')
            <a href="{{ route('carnetizacion.credenciales.index') }}" class="tarjeta dato-grande">
                <span class="numero" style="color: var(--magenta-texto)">{{ number_format($totales['credenciales_activas'], 0, ',', '.') }}</span>
                <strong>Credenciales activas</strong>
                <span class="muted pequeno">Imprimir en formato tarjeta CR80</span>
            </a>
            <a href="{{ route('carnetizacion.socios.index', ['filtro' => 'conyuges']) }}" class="tarjeta dato-grande">
                <span class="numero">{{ number_format($totales['conyuges_dobles'], 0, ',', '.') }}</span>
                <strong>Socios con dos cónyuges activos</strong>
                <span class="muted pequeno">Control de duplicidad familiar</span>
            </a>
        @endcan
    </div>
</section>
@endsection
