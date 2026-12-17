@extends('carnetizacion.layouts.app')

@php($nuevo = ! $socio->exists)
@section('title', $nuevo ? 'Nuevo socio' : 'Editar · '.$socio->persona->nombre_completo)

@section('content')
<div class="pila" style="gap: 24px; max-width: 820px">
    <nav class="ruta" aria-label="Ruta">
        <a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <a href="{{ route('carnetizacion.socios.index') }}">Socios</a> /
        @if ($nuevo) <span>Nuevo</span> @else <a href="{{ route('carnetizacion.socios.show', $socio) }}">{{ $socio->persona->nombre_completo }}</a> / <span>Editar</span> @endif
    </nav>
    <h1>{{ $nuevo ? 'Nuevo socio titular' : 'Editar datos del socio' }}</h1>

    <form method="POST" action="{{ $nuevo ? route('carnetizacion.socios.store') : route('carnetizacion.socios.update', $socio) }}" enctype="multipart/form-data" class="tarjeta" style="gap: 28px">
        @csrf
        @if (! $nuevo) @method('PUT') @endif

        @include('carnetizacion.personas._campos', [
            'persona' => $socio->persona ?? new \App\Models\Persona(),
            'codigoCossmil' => $socio->codigo_cossmil,
            'cossmilRequerido' => true,
            'conDireccion' => true,
        ])

        <fieldset class="pila separador" style="gap: 16px">
            <legend>Datos militares y del Círculo</legend>
            <div class="campos">
                <x-carnetizacion.campo name="boleta_pago" label="N.º Boleta de pago / Reg. COE" :value="$socio->boleta_pago" required autocomplete="off" />
                <x-carnetizacion.campo name="grado_id" label="Grado" type="select" opcional>
                    <option value="">—</option>
                    @foreach ($grados as $g)
                        <option value="{{ $g->id }}" @selected(old('grado_id', $socio->grado_id) == $g->id)>{{ $g->abreviatura ? $g->abreviatura.' — '.$g->nombre : $g->nombre }}</option>
                    @endforeach
                </x-carnetizacion.campo>
                <x-carnetizacion.campo name="arma_id" label="Arma o especialidad" type="select" opcional>
                    <option value="">—</option>
                    @foreach ($armas as $a)
                        <option value="{{ $a->id }}" @selected(old('arma_id', $socio->arma_id) == $a->id)>{{ $a->nombre }}</option>
                    @endforeach
                </x-carnetizacion.campo>
                <x-carnetizacion.campo name="situacion_actual" label="Situación actual" :value="$socio->situacion_actual" opcional placeholder="Ej.: ACTIVO, PASIVO" />
                <x-carnetizacion.campo name="destino" label="Destino o unidad" :value="$socio->destinoRel?->nombre" list="destinos" opcional autocomplete="off" ayuda="Elija de la lista o escriba uno nuevo." />
                <datalist id="destinos">
                    @foreach ($destinos as $d) <option value="{{ $d }}"></option> @endforeach
                </datalist>
                <x-carnetizacion.campo name="fecha_alta_ejercito" label="Alta en el Ejército" type="date" :value="$socio->fecha_alta_ejercito?->format('Y-m-d')" opcional />
                <x-carnetizacion.campo name="fecha_alta_coe" label="Socio del COE desde" type="date" :value="$socio->fecha_alta_coe?->format('Y-m-d')" opcional />
                <x-carnetizacion.campo name="estado_socio" label="Estado del socio" type="select" required>
                    @foreach (\App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::ESTADOS_SOCIO as $e)
                        <option value="{{ $e }}" @selected(old('estado_socio', $socio->estado_socio ?? 'ACTIVO') === $e)>{{ ucfirst(strtolower($e)) }}</option>
                    @endforeach
                </x-carnetizacion.campo>
            </div>
        </fieldset>

        <div class="fila separador">
            <button type="submit" class="btn btn-primario">{{ $nuevo ? 'Registrar socio' : 'Guardar cambios' }}</button>
            <a href="{{ $nuevo ? route('carnetizacion.inicio') : route('carnetizacion.socios.show', $socio) }}" class="btn">Cancelar</a>
        </div>
    </form>
</div>
@endsection
