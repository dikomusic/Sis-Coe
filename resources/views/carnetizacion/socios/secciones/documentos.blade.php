<section class="tarjeta">
    <h2>Documentos de respaldo</h2>
    @if ($documentos->isEmpty())
        <p class="muted" style="margin: 0">No hay documentos cargados.</p>
    @else
        <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr><th scope="col">Tipo</th><th scope="col">Persona</th><th scope="col">Subido</th><th scope="col"><span class="sr-only">Abrir</span></th></tr></thead>
                <tbody>
                @foreach ($documentos as $d)
                    <tr>
                        <td>
                            <strong>{{ \App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::TIPOS_DOCUMENTO[$d->tipo_documento] ?? $d->tipo_documento }}</strong>
                            @if ($d->descripcion) <br><span class="muted pequeno">{{ $d->descripcion }}</span> @endif
                        </td>
                        <td>{{ $d->persona?->nombre_completo ?? '—' }}</td>
                        <td class="num muted">{{ $d->created_at?->format('d/m/Y') ?? '—' }}{{ $d->creador ? ' · '.$d->creador->name : '' }}</td>
                        <td class="acciones">
                            <a href="{{ route('carnetizacion.documentos.show', $d) }}" target="_blank">Abrir</a>
                            @can('carnetizacion-editar')
                                <form method="POST" action="{{ route('carnetizacion.documentos.destroy', $d) }}" style="display: inline; margin-left: 8px" data-confirmar="¿Eliminar este documento de respaldo?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="background: none; border: 0; color: #be123c; font-weight: 700; cursor: pointer; padding: 0; font-size: inherit">Eliminar</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @can('carnetizacion-editar')
        <form method="POST" action="{{ route('carnetizacion.documentos.store', $socio) }}" enctype="multipart/form-data" class="pila separador" style="gap: 16px">
            @csrf
            <h3>Subir documento</h3>
            <div class="campos">
                <x-carnetizacion.campo name="persona_id" label="De quién es" type="select" required>
                    @foreach ($personasDelExpediente as $per)
                        <option value="{{ $per->id }}" @selected(old('persona_id') == $per->id)>{{ $per->nombre_completo }}</option>
                    @endforeach
                </x-carnetizacion.campo>
                <x-carnetizacion.campo name="tipo_documento" label="Tipo de documento" type="select" required>
                    <option value="">Elija uno</option>
                    @foreach (\App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::TIPOS_DOCUMENTO as $cod => $nom)
                        <option value="{{ $cod }}" @selected(old('tipo_documento') === $cod)>{{ $nom }}</option>
                    @endforeach
                </x-carnetizacion.campo>
                <x-carnetizacion.campo name="archivo" label="Archivo" type="file" accept=".pdf,image/jpeg,image/png" required ayuda="PDF, JPG o PNG, hasta 10 MB." />
                <x-carnetizacion.campo name="descripcion" label="Nota" opcional />
            </div>
            <div><button type="submit" class="btn btn-oscuro">Subir documento</button></div>
        </form>
    @endcan
</section>
