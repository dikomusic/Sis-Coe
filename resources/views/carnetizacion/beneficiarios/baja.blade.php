@extends('carnetizacion.layouts.app')

@php($p = $b->persona)
@section('title', 'Baja · '.$p->nombre_completo)

@section('content')
<div class="angosto">
    <nav class="ruta" aria-label="Ruta">
        <a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <a href="{{ route('carnetizacion.socios.index') }}">Socios</a> /
        <a href="{{ route('carnetizacion.socios.show', $b->socioTitular) }}">{{ $b->socioTitular->persona->nombre_completo }}</a> / <span>Baja</span>
    </nav>
    <div class="pila" style="gap: 6px">
        <h1>Dar de baja a {{ $p->nombre_completo }}</h1>
        <span class="muted">{{ $b->parentescoRel?->nombre ?? 'Beneficiario' }} de {{ trim(($b->socioTitular->gradoRel?->abreviatura ?? '').' '.$b->socioTitular->persona->nombre_completo) }}@if ($b->fecha_alta_coe) · desde {{ $b->fecha_alta_coe->format('d/m/Y') }}@endif</span>
    </div>

    <ol class="pasos" aria-label="Pasos" data-solo-js hidden>
        <li data-indicador-paso="1"><span>PASO 1</span>Motivo</li>
        <li data-indicador-paso="2"><span>PASO 2</span>Documento</li>
        <li data-indicador-paso="3"><span>PASO 3</span>Confirmar</li>
    </ol>

    <form method="POST" action="{{ route('carnetizacion.beneficiarios.baja.store', $b) }}" enctype="multipart/form-data" class="tarjeta" style="gap: 24px"
          data-pasos data-paso-inicial="{{ $errors->hasAny(['documento', 'fecha', 'observacion']) ? 2 : 1 }}">
        @csrf
        <section data-paso="1" class="pila">
            <fieldset class="pila" style="gap: 10px">
                <legend>¿Por qué deja de ser beneficiario?</legend>
                @foreach ($motivos as $m)
                    <label class="opcion">
                        <input type="radio" name="motivo" value="{{ $m }}" required
                               @checked(old('motivo', $motivos[0] ?? 'OTRO') === $m)>
                        <span><strong>{{ \App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::MOTIVOS_BAJA_BENEFICIARIO[$m] ?? $m }}</strong></span>
                    </label>
                @endforeach
                @error('motivo') <span class="error">{{ $message }}</span> @enderror
            </fieldset>
        </section>

        <section data-paso="2" class="pila" style="gap: 16px">
            <h2>Documento de respaldo y fecha</h2>
            <x-carnetizacion.campo name="documento" label="Documento de respaldo" type="file" accept=".pdf,image/jpeg,image/png" opcional ayuda="PDF, JPG o PNG, hasta 10 MB." />
            <div class="campos">
                <x-carnetizacion.campo name="fecha" label="Fecha de la baja" type="date" :value="now()->format('Y-m-d')" required max="{{ now()->format('Y-m-d') }}" />
                <x-carnetizacion.campo name="observacion" label="Observación" opcional placeholder="Ej.: presentado por el titular en ventanilla" />
            </div>
        </section>

        <section data-paso="3" class="pila" style="gap: 16px">
            <h2>Antes de confirmar</h2>
            <div class="aviso aviso-oscuro">
                <span>
                    @if ($credencialActiva)
                        <strong>Su credencial activa pasará a estado INACTIVO.</strong>
                    @endif
                    El registro quedará en estado BAJA con la observación y el respaldo correspondiente.
                </span>
            </div>
        </section>

        <div class="fila entre separador">
            <a href="{{ route('carnetizacion.socios.show', $b->socioTitular) }}" class="btn">Cancelar</a>
            <span class="fila">
                <button type="button" class="btn" data-atras data-solo-js hidden>Atrás</button>
                <button type="button" class="btn btn-primario" data-siguiente data-solo-js hidden>Continuar</button>
                <button type="submit" class="btn btn-peligro-lleno" data-confirmar-baja>Confirmar baja</button>
            </span>
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[data-pasos]');
    form.addEventListener('paso', (e) => {
        form.querySelector('[data-atras]').hidden = e.detail === 1;
        form.querySelector('[data-siguiente]').hidden = e.detail === 3;
        form.querySelector('[data-confirmar-baja]').hidden = e.detail !== 3;
    });
    form.dispatchEvent(new CustomEvent('paso', { detail: Number(form.dataset.pasoInicial) }));
});
</script>
@endsection
