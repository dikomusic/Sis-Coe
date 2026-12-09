@extends('carnetizacion.layouts.app')

@section('title', 'Credenciales')

@section('content')
<div class="cabecera">
    <div>
        <nav class="ruta" aria-label="Ruta"><a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <span>Credenciales</span></nav>
        <h1>Credenciales</h1>
        <span class="muted">Para emitir una credencial, abra el expediente del socio titular.</span>
    </div>
</div>

<form method="GET" action="{{ route('carnetizacion.credenciales.pdf.lote') }}" target="_blank" class="tarjeta">
    <div class="fila entre" style="align-items: flex-end">
        <div class="pila" style="gap: 4px">
            <h2 class="titulo-seccion">Credenciales activas para imprimir (CR80)</h2>
            <span class="muted">Seleccione las credenciales a generar en PDF (anverso y reverso con QR).</span>
        </div>
        @if ($activas->isNotEmpty())
            <div class="fila">
                <label for="lados" class="etiqueta">Caras</label>
                <select id="lados" name="lados" style="width: auto">
                    <option value="ambos">Anverso y reverso (dúplex)</option>
                    <option value="anverso">Solo anverso</option>
                </select>
                <button type="submit" class="btn btn-oscuro">Generar PDF (<span data-contador>{{ $activas->count() }}</span>)</button>
            </div>
        @endif
    </div>

    @if ($activas->isEmpty())
        <p class="muted" style="margin: 0">No hay credenciales activas emitidas para socios o beneficiarios.</p>
    @else
        <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr>
                    <th scope="col"><input type="checkbox" data-todos="ids[]" checked aria-label="Elegir todas"></th>
                    <th scope="col">N.º</th><th scope="col">Titular</th><th scope="col">Motivo</th><th scope="col">Emitida</th><th scope="col">Vence</th><th scope="col"><span class="sr-only">Acciones</span></th>
                </tr></thead>
                <tbody>
                @foreach ($activas as $c)
                    @php($persona = $c->persona)
                    @php($socioId = $persona?->beneficiario?->socio_titular_id ?? $persona?->socio?->id)
                    @php($numero = \App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::numeroCredencial($c->id))
                    <tr @if (session('recien_emitida') === $c->id) style="background: var(--magenta-claro)" @endif>
                        <td><input type="checkbox" name="ids[]" value="{{ $c->id }}" checked aria-label="Incluir {{ $persona?->nombre_completo }}" style="width: 20px; height: 20px"></td>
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
                        <td class="acciones">
                            <a href="{{ route('carnetizacion.credenciales.pdf', $c) }}" target="_blank">PDF</a>
                            @if ($socioId)
                                · <a href="{{ route('carnetizacion.socios.show', [$socioId, 'seccion' => 'credenciales']) }}">Expediente</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="ayuda" style="margin: 0">El PDF se abre en otra pestaña con tamaño CR80 exacto (85.6 × 54 mm). Imprímalo al 100 % sin ajustar a la página.</p>
    @endif
</form>

<section class="tarjeta">
    <h2 class="titulo-seccion">Credenciales inactivas recientes</h2>
    @if ($inactivas->isEmpty())
        <p class="muted" style="margin: 0">No hay credenciales inactivas registradas.</p>
    @else
        <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr><th scope="col">N.º</th><th scope="col">Titular</th><th scope="col">Motivo</th><th scope="col">Emisión / Vencimiento</th><th scope="col">Estado</th></tr></thead>
                <tbody>
                @foreach ($inactivas as $c)
                    <tr>
                        <td class="num">{{ \App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::numeroCredencial($c->id) }}</td>
                        <td>{{ $c->persona?->nombre_completo }}</td>
                        <td class="muted">{{ $c->motivo }}</td>
                        <td class="num muted">{{ $c->fecha_emision?->format('d/m/Y') }} → {{ $c->fecha_vencimiento?->format('d/m/Y') }}</td>
                        <td><x-carnetizacion.estado valor="INACTIVO" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
