@php($activos = $beneficiarios->where('estado_beneficiario', 'ACTIVO')->count())
<section class="pila" style="gap: 16px">
    @if ($conyugesActivos > 1)
        <div class="aviso aviso-atencion" role="status">Tiene {{ $conyugesActivos }} cónyuges activos. Solo puede haber uno: dé de baja al que corresponda.</div>
    @endif

    <div class="fila entre">
        <h2>{{ $beneficiarios->count() }} {{ $beneficiarios->count() === 1 ? 'beneficiario' : 'beneficiarios' }} · {{ $activos }} {{ $activos === 1 ? 'activo' : 'activos' }}</h2>
        @can('carnetizacion-editar')
            <a href="{{ route('carnetizacion.beneficiarios.create', $socio) }}" class="btn">Agregar beneficiario</a>
        @endcan
    </div>

    @if ($beneficiarios->isEmpty())
        <p class="muted">Todavía no tiene beneficiarios registrados.</p>
    @else
        <div class="grid-auto" style="--min: 300px">
            @foreach ($beneficiarios as $b)
                @php($baja = $b->estado_beneficiario === 'BAJA')
                @php($vigente = $b->credenciales->first())
                <article id="beneficiario-{{ $b->id }}" class="tarjeta persona {{ $baja ? 'apagada' : '' }}" style="gap: 12px">
                    <div class="fila entre" style="align-items: flex-start; gap: 8px">
                        <div class="pila" style="gap: 4px">
                            <span class="parentesco">{{ $b->parentescoRel?->nombre ?? 'Beneficiario' }}</span>
                            <strong style="font-size: 17px">{{ $b->persona?->nombre_completo }}</strong>
                        </div>
                        <x-carnetizacion.estado :valor="$b->estado_beneficiario ?? 'ACTIVO'" />
                    </div>
                    <span class="muted pequeno">
                        {{ collect([
                            $b->persona?->ci ? 'CI '.$b->persona->ci_completo : null,
                            $b->persona?->fecha_nacimiento ? \Illuminate\Support\Carbon::parse($b->persona->fecha_nacimiento)->age.' años' : null,
                            $vigente ? 'Credencial activa hasta '.$vigente->fecha_vencimiento->format('d/m/Y') : (! $baja ? 'Sin credencial activa' : null),
                        ])->filter()->join(' · ') }}
                    </span>
                    @can('carnetizacion-editar')
                        <div class="acciones">
                            @if ($baja)
                                <form method="POST" action="{{ route('carnetizacion.beneficiarios.reactivar', $b) }}" data-confirmar="¿Reactivar a {{ $b->persona?->nombre_completo }}?">
                                    @csrf
                                    <button type="submit" class="btn btn-chico">Reactivar</button>
                                </form>
                            @else
                                <a href="{{ route('carnetizacion.credenciales.create', ['socio' => $socio->id, 'beneficiario' => $b->id]) }}" class="btn btn-chico btn-oscuro">{{ $vigente ? 'Renovar credencial' : 'Credencial' }}</a>
                                <a href="{{ route('carnetizacion.beneficiarios.edit', $b) }}" class="btn btn-chico">Editar</a>
                                <a href="{{ route('carnetizacion.beneficiarios.baja', $b) }}" class="btn btn-chico btn-peligro">Dar de baja</a>
                            @endif
                        </div>
                    @endcan
                </article>
            @endforeach
        </div>
    @endif
</section>
