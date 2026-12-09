<section class="grid-auto" style="--min: 360px">
    <div class="tarjeta">
        <h2>Datos personales</h2>
        <dl class="datos-lista">
            <dt>Nombre completo</dt><dd>{{ $p->nombre_completo }}</dd>
            <dt>CI</dt><dd>{{ $p->ci ? $p->ci_completo : '—' }}</dd>
            <dt>Código COSSMIL</dt><dd>{{ $socio->codigo_cossmil ?? '—' }}</dd>
            <dt>Nacimiento</dt><dd>{{ $p->fecha_nacimiento ? \Illuminate\Support\Carbon::parse($p->fecha_nacimiento)->format('d/m/Y').' ('.\Illuminate\Support\Carbon::parse($p->fecha_nacimiento)->age.' años)' : '—' }}</dd>
            <dt>Género</dt><dd>{{ ['F' => 'Femenino', 'M' => 'Masculino'][$p->genero] ?? '—' }}</dd>
            <dt>Grupo sanguíneo</dt><dd>{{ $p->tipo_sangre ?? '—' }}</dd>
            <dt>Teléfono</dt><dd>{{ $p->telf_cel ?? '—' }}</dd>
            <dt>Dirección</dt><dd>{{ $p->direccion ?? '—' }}</dd>
        </dl>
    </div>
    <div class="tarjeta">
        <h2>Datos militares y del Círculo</h2>
        <dl class="datos-lista">
            <dt>Boleta / Reg. COE</dt><dd>{{ $socio->boleta_pago ?? '—' }}</dd>
            <dt>Grado</dt><dd>{{ $socio->gradoRel ? trim(($socio->gradoRel->abreviatura ? $socio->gradoRel->abreviatura.' — ' : '').$socio->gradoRel->nombre) : '—' }}</dd>
            <dt>Arma o especialidad</dt><dd>{{ $socio->armaRel?->nombre ?? '—' }}</dd>
            <dt>Situación actual</dt><dd>{{ $socio->situacion_actual ?? '—' }}</dd>
            <dt>Destino</dt><dd>{{ $socio->destinoRel?->nombre ?? '—' }}</dd>
            <dt>Alta en el Ejército</dt><dd>{{ $socio->fecha_alta_ejercito?->format('d/m/Y') ?? '—' }}</dd>
            <dt>Socio del COE desde</dt><dd>{{ $socio->fecha_alta_coe?->format('d/m/Y') ?? '—' }}</dd>
            <dt>Estado</dt><dd><x-carnetizacion.estado :valor="$socio->estado_socio ?? 'ACTIVO'" /></dd>
        </dl>
        @can('carnetizacion-editar') <div><a href="{{ route('carnetizacion.socios.edit', $socio) }}" class="btn">Editar datos</a></div> @endcan
    </div>
</section>
