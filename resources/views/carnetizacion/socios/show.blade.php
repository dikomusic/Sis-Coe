@extends('carnetizacion.layouts.app')

@php($p = $socio->persona)
@section('title', $p->nombre_completo)

@section('content')
<nav class="ruta" aria-label="Ruta"><a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <a href="{{ route('carnetizacion.socios.index') }}">Socios</a> / <span>{{ $p->nombre_completo }}</span></nav>

<header class="ficha">
    @php($rutaFoto = $p->foto ? ltrim(preg_replace('#^storage/#', '', $p->foto), '/') : null)
    @if ($rutaFoto && \Illuminate\Support\Facades\Storage::disk('public')->exists($rutaFoto))
        <img class="foto" src="{{ route('carnetizacion.personas.foto', $p) }}" alt="Foto de {{ $p->nombre_completo }}">
    @else
        <div class="foto" role="img" aria-label="Sin foto">Sin foto</div>
    @endif
    <div class="datos">
        <div class="fila" style="gap: 8px">
            @if ($socio->gradoRel || $socio->armaRel)
                <span class="grado">{{ collect([$socio->gradoRel?->nombre ?? $socio->gradoRel?->abreviatura, $socio->armaRel?->nombre])->filter()->join(' · ') }}</span>
            @endif
            <x-carnetizacion.estado :valor="$socio->estado_socio ?? 'ACTIVO'" />
            @if ($credencialPropia) <x-carnetizacion.estado valor="VIGENTE" /> @endif
        </div>
        <h1>{{ $p->nombre_completo }}</h1>
        <dl>
            <div><dt>CI</dt><dd>{{ $p->ci ? $p->ci_completo : '—' }}</dd></div>
            <div><dt>COSSMIL</dt><dd>{{ $socio->codigo_cossmil ?? '—' }}</dd></div>
            <div><dt>Destino</dt><dd>{{ $socio->destinoRel?->nombre ?? '—' }}</dd></div>
            <div><dt>Socio desde</dt><dd>{{ $socio->fecha_alta_coe?->format('d/m/Y') ?? '—' }}</dd></div>
        </dl>
    </div>
    @can('carnetizacion-editar')
        <div class="acciones">
            <a href="{{ route('carnetizacion.credenciales.create', ['socio' => $socio->id]) }}" class="btn btn-primario">{{ $credencialPropia ? 'Renovar credencial' : 'Emitir credencial' }}</a>
            <a href="{{ route('carnetizacion.socios.edit', $socio) }}" class="btn btn-claro">Editar datos</a>
        </div>
    @endcan
</header>

<nav class="pestanas" aria-label="Secciones del expediente">
    @foreach ([
        'beneficiarios' => 'Beneficiarios ('.$beneficiarios->count().')',
        'datos' => 'Datos personales',
        'credenciales' => 'Credenciales',
        'documentos' => 'Documentos',
    ] as $clave => $texto)
        <a href="{{ route('carnetizacion.socios.show', [$socio, 'seccion' => $clave]) }}" @if ($seccion === $clave) aria-current="page" @endif>{{ $texto }}</a>
    @endforeach
</nav>

@include('carnetizacion.socios.secciones.'.$seccion)
@endsection
