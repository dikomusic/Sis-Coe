@extends('carnetizacion.layouts.app')

@section('title', 'Emitir credencial')

@section('content')
<nav class="ruta" aria-label="Ruta"><a href="{{ route('carnetizacion.inicio') }}">Inicio</a> / <a href="{{ route('carnetizacion.socios.show', $socio) }}">{{ $socio->persona->nombre_completo }}</a> / <span>Emitir credencial</span></nav>
<h1>Emitir credencial</h1>

<div class="fila" style="align-items: flex-start; gap: 32px">
    <form method="POST" action="{{ route('carnetizacion.credenciales.store') }}" class="tarjeta" style="flex: 1 1 380px; gap: 18px">
        @csrf
        <input type="hidden" name="socio_id" value="{{ $socio->id }}">

        <x-carnetizacion.campo name="persona_id" label="Para" type="select" required>
            @foreach ($titulares as $t)
                @php($vig = $vigentes->get($t['persona_id']))
                <option value="{{ $t['persona_id'] }}" @selected($elegido === (string) $t['persona_id'])
                    data-vigente="{{ $vig ? 'Tiene la credencial N.º '.\App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::numeroCredencial($vig->id).' activa hasta '.$vig->fecha_vencimiento->format('d/m/Y').'. Al emitir una nueva, la anterior pasará a INACTIVO.' : '' }}"
                    data-tope-edad="{{ $t['tope_edad'] ?? '' }}">
                    {{ $t['texto'] }}{{ $t['beneficiario'] && $t['beneficiario']->estado_beneficiario !== 'ACTIVO' ? ' ('.mb_strtolower($t['beneficiario']->estado_beneficiario).')' : '' }}
                </option>
            @endforeach
        </x-carnetizacion.campo>
        <p class="aviso aviso-atencion" data-aviso-vigente hidden style="margin: 0"></p>
        <p class="aviso aviso-atencion" data-aviso-edad hidden style="margin: 0"></p>

        <fieldset class="pila" style="gap: 8px">
            <legend style="font-size: 14px; margin-bottom: 4px">Motivo de emisión</legend>
            @foreach (\App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::MOTIVOS_EMISION as $valor => $texto)
                <label class="check"><input type="radio" name="motivo_estado" value="{{ $valor }}" @checked(old('motivo_estado', 'AFILIACION') === $valor) required> {{ $texto }}</label>
            @endforeach
            @error('motivo_estado') <span class="error">{{ $message }}</span> @enderror
        </fieldset>

        <div class="campos">
            <x-carnetizacion.campo name="fecha_vencimiento" label="Fecha de vencimiento" type="date" :value="$vencimiento->format('Y-m-d')" required />
        </div>

        <div class="fila separador">
            <button type="submit" class="btn btn-primario">Emitir credencial</button>
            <a href="{{ route('carnetizacion.socios.show', [$socio, 'seccion' => 'credenciales']) }}" class="btn">Cancelar</a>
        </div>
    </form>

    <section class="pila" aria-label="Qué sigue" style="flex: 1 1 340px; gap: 12px">
        <div class="tarjeta oscura">
            <h2 style="color: var(--oro)">Después de emitir</h2>
            <ol style="margin: 0; padding-left: 20px; line-height: 1.7; color: var(--texto-sobre-negro)">
                <li>La credencial queda activa en el listado de <strong style="color: #fff">Credenciales</strong>.</li>
                <li>Desde ahí puede generar el PDF CR80 individual o en lote (anverso y reverso con QR).</li>
                <li>Imprímalo al 100 % en su impresora de tarjetas (sin escalado).</li>
            </ol>
        </div>
        @if (! $socio->persona->foto)
            <div class="aviso aviso-atencion">El socio no tiene foto: la credencial saldrá con “Sin foto”. <a href="{{ route('carnetizacion.socios.edit', $socio) }}">Subir foto</a></div>
        @endif
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const para = document.getElementById('persona_id');
    const aviso = document.querySelector('[data-aviso-vigente]');
    const avisoEdad = document.querySelector('[data-aviso-edad]');
    const inputVence = document.getElementById('fecha_vencimiento');
    const defaultVence = inputVence?.value || '';

    const actualizar = () => {
        const opt = para.selectedOptions[0];
        const texto = opt?.dataset.vigente || '';
        aviso.textContent = texto; aviso.hidden = texto === '';
        if (texto && document.querySelector('[name=motivo_estado]:checked')?.value === 'AFILIACION') {
            document.querySelector('[name=motivo_estado][value=RENOVACION_POR_CADUCIDAD]').checked = true;
        }

        const topeEdad = opt?.dataset.topeEdad || '';
        if (topeEdad && inputVence) {
            inputVence.max = topeEdad;
            if (defaultVence && topeEdad < defaultVence) {
                inputVence.value = topeEdad;
                avisoEdad.textContent = `Normativa COE: por límite de 25 años en hijos, la credencial vence como máximo el ${topeEdad.split('-').reverse().join('/')}.`;
                avisoEdad.hidden = false;
            } else {
                inputVence.value = defaultVence;
                avisoEdad.hidden = true;
            }
        } else if (inputVence) {
            inputVence.removeAttribute('max');
            inputVence.value = defaultVence;
            avisoEdad.hidden = true;
        }
    };
    para.addEventListener('change', actualizar);
    actualizar();
});
</script>
@endsection
