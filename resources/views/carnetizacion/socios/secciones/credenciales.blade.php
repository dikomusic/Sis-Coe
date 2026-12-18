<section class="tarjeta">
    <div class="fila entre">
        <h2>Credenciales del socio y sus beneficiarios</h2>
        @can('carnetizacion-editar') <a href="{{ route('carnetizacion.credenciales.create', ['socio' => $socio->id]) }}" class="btn btn-primario">Emitir credencial</a> @endcan
    </div>
    @if ($credenciales->isEmpty())
        <p class="muted" style="margin: 0">Todavía no se emitió ninguna credencial.</p>
    @else
        <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr><th scope="col">N.º</th><th scope="col">Para</th><th scope="col">Emitida</th><th scope="col">Vence</th><th scope="col">Motivo</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                @foreach ($credenciales as $c)
                    @php($numero = \App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::numeroCredencial($c->id))
                    @php($esBen = $c->persona?->beneficiario !== null)
                    <tr>
                        <td class="num">{{ $numero }}</td>
                        <td>{{ $esBen ? $c->persona->nombre_completo.' ('.($c->persona->beneficiario->parentescoRel?->nombre ?? 'Beneficiario').')' : 'El socio' }}</td>
                        <td class="num">{{ $c->fecha_emision?->format('d/m/Y') ?? '—' }}</td>
                        <td class="num">{{ $c->fecha_vencimiento?->format('d/m/Y') ?? '—' }}</td>
                        <td class="muted">{{ $c->motivo }}</td>
                        <td>
                            @if ($c->estado === 'ACTIVO')
                                <x-carnetizacion.estado :valor="$c->fecha_vencimiento?->isPast() ? 'VENCIDA' : 'VIGENTE'" />
                            @else
                                <x-carnetizacion.estado valor="INACTIVO" />
                            @endif
                        </td>
                        <td class="acciones">
                            @if ($c->estado === 'ACTIVO' && ! ($c->fecha_vencimiento?->isPast() ?? false))
                                @can('carnetizacion-editar')
                                    <a href="{{ route('carnetizacion.credenciales.pdf', $c) }}" target="_blank">PDF CR80</a>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
