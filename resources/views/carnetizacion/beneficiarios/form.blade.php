@extends('carnetizacion.layouts.app')

@php($nuevo = ! $beneficiario->exists)
@section('title', $nuevo ? 'Nuevo beneficiario' : 'Editar · '.$beneficiario->persona->nombre_completo)

@section('content')
<div class="pila" style="gap: 24px; max-width: 820px">
    <nav class="ruta" aria-label="Ruta">
        <a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <a href="{{ route('carnetizacion.socios.index') }}">Socios</a> /
        <a href="{{ route('carnetizacion.socios.show', $socio) }}">{{ $socio->persona->nombre_completo }}</a> /
        <span>{{ $nuevo ? 'Nuevo beneficiario' : $beneficiario->persona->nombre_completo }}</span>
    </nav>
    <h1>{{ $nuevo ? 'Agregar beneficiario a '.$socio->persona->nombre_completo : 'Editar beneficiario' }}</h1>

    <form method="POST" action="{{ $nuevo ? route('carnetizacion.beneficiarios.store', $socio) : route('carnetizacion.beneficiarios.update', $beneficiario) }}" enctype="multipart/form-data" class="tarjeta" style="gap: 28px">
        @csrf
        @if (! $nuevo) @method('PUT') @endif

        <fieldset class="pila" style="gap: 16px">
            <legend>Vínculo con el socio titular</legend>
            <div class="campos">
                <x-carnetizacion.campo name="parentesco_id" label="Parentesco" type="select" required>
                    <option value="">Elija parentesco</option>
                    @foreach ($parentescos as $par)
                        <option value="{{ $par->id }}" @selected(old('parentesco_id', $beneficiario->parentesco_id) == $par->id)>{{ $par->nombre }}</option>
                    @endforeach
                </x-carnetizacion.campo>
                <x-carnetizacion.campo name="fecha_alta_coe" label="Alta en el COE" type="date"
                    :value="$beneficiario->fecha_alta_coe?->format('Y-m-d') ?? now()->format('Y-m-d')" opcional max="{{ now()->format('Y-m-d') }}" />
                @if (! $nuevo)
                    <x-carnetizacion.campo name="estado_beneficiario" label="Estado" type="select" required ayuda="Para dar de baja formal (inactivando credenciales), use el botón Dar de baja en el expediente.">
                        @foreach (\App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::ESTADOS_BENEFICIARIO_EDICION as $e)
                            <option value="{{ $e }}" @selected(old('estado_beneficiario', $beneficiario->estado_beneficiario ?? 'ACTIVO') === $e)>{{ ucfirst(strtolower($e)) }}</option>
                        @endforeach
                    </x-carnetizacion.campo>
                @endif
                <x-carnetizacion.campo name="observacion" label="Observación" type="textarea" :value="$beneficiario->observacion" opcional class="ancho" />
            </div>
        </fieldset>

        @include('carnetizacion.personas._campos', [
            'persona' => $beneficiario->persona ?? new \App\Models\Persona(),
            'codigoCossmil' => $beneficiario->codigo_cossmil,
            'cossmilRequerido' => false,
            'conDireccion' => false,
        ])

        @if ($nuevo)
            <fieldset class="pila separador" style="gap: 16px">
                <legend>Documento de respaldo (opcional)</legend>
                <div class="campos">
                    <x-carnetizacion.campo name="tipo_documento" label="Tipo de documento" type="select" opcional>
                        <option value="">—</option>
                        @foreach (\App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::TIPOS_DOCUMENTO as $cod => $nom)
                            <option value="{{ $cod }}" @selected(old('tipo_documento') === $cod)>{{ $nom }}</option>
                        @endforeach
                    </x-carnetizacion.campo>
                    <x-carnetizacion.campo name="documento" label="Archivo" type="file" accept=".pdf,image/jpeg,image/png" opcional ayuda="PDF, JPG o PNG, hasta 10 MB." />
                </div>
            </fieldset>
        @endif

        <div class="fila separador">
            <button type="submit" class="btn btn-primario">{{ $nuevo ? 'Registrar beneficiario' : 'Guardar cambios' }}</button>
            <a href="{{ route('carnetizacion.socios.show', $socio) }}" class="btn">Cancelar</a>
        </div>
    </form>
</div>
@endsection
