@extends('carnetizacion.layouts.app')

@section('title', 'Credenciales')

@section('content')
<div class="cabecera">
    <div>
        <nav class="ruta" aria-label="Ruta"><a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <span>Credenciales</span></nav>
        <h1>Credenciales</h1>
        <span class="muted">Para emitir una nueva credencial, abra el expediente del socio titular.</span>
    </div>
</div>

<!-- Filtros y Buscador -->
<form method="GET" action="{{ route('carnetizacion.credenciales.index') }}" class="tarjeta" role="search">
    <div class="campos" style="align-items: end">
        <div class="campo ancho" style="grid-column: span 2">
            <label for="q">Buscar por N.º de credencial, CI o nombre</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Ej.: 000125, 3551825, Quispe">
        </div>
        <div class="campo">
            <label for="filtro">Estado</label>
            <select id="filtro" name="filtro">
                <option value="vigentes" @selected($filtro === 'vigentes')>Vigentes</option>
                <option value="por_vencer" @selected($filtro === 'por_vencer')>Por vencer (30 días)</option>
                <option value="vencidas" @selected($filtro === 'vencidas')>Vencidas</option>
                <option value="inactivas" @selected($filtro === 'inactivas')>Inactivas / Anuladas</option>
            </select>
        </div>
        <div class="fila">
            <button type="submit" class="btn btn-oscuro">Filtrar</button>
            @if ($q !== '' || $filtro !== 'vigentes')
                <a href="{{ route('carnetizacion.credenciales.index') }}">Limpiar</a>
            @endif
        </div>
    </div>
</form>

<!-- Listado paginado + Impresión en lote por POST (máx. 40 por lote, sin pre-seleccionar todo) -->
<section class="tarjeta">
    @if ($puedeImprimir)
        <form method="POST" action="{{ route('carnetizacion.credenciales.pdf.lote') }}" target="_blank" class="pila" style="gap: 16px">
            @csrf
            <div class="fila entre" style="align-items: flex-end">
                <div class="pila" style="gap: 4px">
                    <h2 class="titulo-seccion">
                        {{ $filtro === 'por_vencer' ? 'Credenciales por vencer en 30 días' : 'Credenciales vigentes para imprimir (CR80)' }}
                    </h2>
                    <span class="muted">Marque solo las credenciales que desea imprimir (hasta 40 por lote).</span>
                </div>
                @if ($credenciales->isNotEmpty())
                    <div class="fila">
                        <label for="lados" class="etiqueta">Caras</label>
                        <select id="lados" name="lados" style="width: auto">
                            <option value="ambos">Anverso y reverso (dúplex)</option>
                            <option value="anverso">Solo anverso</option>
                        </select>
                        <button type="submit" class="btn btn-oscuro">Generar PDF (<span data-contador>0</span>)</button>
                    </div>
                @endif
            </div>
    @else
        <div class="pila" style="gap: 16px">
            <div class="pila" style="gap: 4px">
                <h2 class="titulo-seccion">
                    {{ $filtro === 'vencidas' ? 'Credenciales vencidas (requieren renovación)' : 'Credenciales inactivas / anuladas' }}
                </h2>
                <span class="muted">Las credenciales vencidas o inactivas no pueden imprimirse; renueve desde el expediente del socio.</span>
            </div>
    @endif

    @if ($credenciales->isEmpty())
        <p class="muted" style="margin: 0">No hay credenciales que coincidan con este filtro.</p>
    @else
        <div class="tabla-scroll">
            <table class="tabla">
                <thead>
                    <tr>
                        @if ($puedeImprimir)
                            <th scope="col"><input type="checkbox" data-todos="ids[]" aria-label="Elegir todas en esta página"></th>
                        @endif
                        <th scope="col">N.º</th>
                        <th scope="col">Titular</th>
                        <th scope="col">Motivo</th>
                        <th scope="col">Emitida</th>
                        <th scope="col">Vence</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($credenciales as $c)
                    @php($persona = $c->persona)
                    @php($socioId = $persona?->beneficiario?->socio_titular_id ?? $persona?->socio?->id)
                    @php($numero = \App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::numeroCredencial($c->id))
                    @php($esRecienEmitida = session('recien_emitida') === $c->id)
                    @php($vencida = $c->fecha_vencimiento?->isPast() ?? false)
                    <tr @if ($esRecienEmitida) style="background: var(--magenta-claro)" @endif>
                        @if ($puedeImprimir)
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $c->id }}" @checked($esRecienEmitida) aria-label="Incluir {{ $persona?->nombre_completo }}" style="width: 20px; height: 20px">
                            </td>
                        @endif
                        <td class="num">{{ $numero }}</td>
                        <td>
                            <strong>{{ $persona?->nombre_completo }}</strong><br>
                            <span class="muted pequeno">
                                {{ $persona?->beneficiario ? ($persona->beneficiario->parentescoRel?->nombre ?? 'Beneficiario').' de '.$persona->beneficiario->socioTitular?->persona?->nombre_completo : 'Socio titular' }}
                            </span>
                        </td>
                        <td class="muted">{{ $c->motivo }}</td>
                        <td class="num muted">{{ $c->fecha_emision?->format('d/m/Y') }}</td>
                        <td class="num">{{ $c->fecha_vencimiento?->format('d/m/Y') }}</td>
                        <td>
                            @if ($c->estado === 'ACTIVO')
                                <x-carnetizacion.estado :valor="$vencida ? 'VENCIDA' : 'VIGENTE'" />
                            @else
                                <x-carnetizacion.estado valor="INACTIVO" />
                            @endif
                        </td>
                        <td class="acciones">
                            @if ($puedeImprimir && ! $vencida)
                                <a href="{{ route('carnetizacion.credenciales.pdf', $c) }}" target="_blank">PDF</a>
                                @if ($socioId) · @endif
                            @endif
                            @if ($socioId)
                                <a href="{{ route('carnetizacion.socios.show', [$socioId, 'seccion' => 'credenciales']) }}">Expediente</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <x-carnetizacion.paginacion :paginador="$credenciales" />
        @if ($puedeImprimir)
            <p class="ayuda" style="margin: 0">El PDF se abre en otra pestaña con tamaño CR80 exacto (85.6 × 54 mm). Imprímalo al 100 % sin ajustar a la página.</p>
        @endif
    @endif

    @if ($puedeImprimir)
        </form>
    @else
        </div>
    @endif
</section>
@endsection
