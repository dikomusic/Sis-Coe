<fieldset class="pila" style="gap: 16px">
    <legend>Identificación</legend>
    <div class="campos">
        <x-carnetizacion.campo name="paterno" label="Apellido paterno" :value="$persona->paterno" autocomplete="off" />
        <x-carnetizacion.campo name="materno" label="Apellido materno" :value="$persona->materno" opcional autocomplete="off" />
        <x-carnetizacion.campo name="nombres" label="Nombres" :value="$persona->nombres" required autocomplete="off" />
    </div>
    <div class="campos">
        <x-carnetizacion.campo name="ci" label="Cédula de identidad (CI)" :value="$persona->ci" opcional ayuda="Solo número o alfanumérico sin espacios." />
        <x-carnetizacion.campo name="complemento" label="Complemento" :value="$persona->complemento" opcional ayuda="Por ejemplo 1A." maxlength="10" />
        <x-carnetizacion.campo name="codigo_cossmil" label="Código COSSMIL" :value="$codigoCossmil ?? ''" :required="$cossmilRequerido ?? false" :opcional="!($cossmilRequerido ?? false)" />
    </div>
</fieldset>

<fieldset class="pila separador" style="gap: 16px">
    <legend>Datos personales</legend>
    <div class="campos">
        <x-carnetizacion.campo name="fecha_nacimiento" label="Fecha de nacimiento" type="date"
            :value="$persona->fecha_nacimiento ? \Illuminate\Support\Carbon::parse($persona->fecha_nacimiento)->format('Y-m-d') : null"
            opcional max="{{ now()->format('Y-m-d') }}" />
        <x-carnetizacion.campo name="genero" label="Género" type="select" opcional>
            <option value="">—</option>
            <option value="F" @selected(old('genero', $persona->genero) === 'F')>Femenino</option>
            <option value="M" @selected(old('genero', $persona->genero) === 'M')>Masculino</option>
        </x-carnetizacion.campo>
        <x-carnetizacion.campo name="tipo_sangre" label="Grupo sanguíneo" type="select" opcional>
            <option value="">—</option>
            @foreach (\App\Modules\Carnetizacion\Support\CatalogosCarnetizacion::GRUPOS_SANGUINEOS as $g)
                <option value="{{ $g }}" @selected(old('tipo_sangre', $persona->tipo_sangre) === $g)>{{ $g }}</option>
            @endforeach
        </x-carnetizacion.campo>
        <x-carnetizacion.campo name="telf_cel" label="Teléfono / Celular" type="tel" :value="$persona->telf_cel" opcional autocomplete="off" />
        @if ($conDireccion ?? false)
            <x-carnetizacion.campo name="direccion" label="Dirección" :value="$persona->direccion" opcional class="ancho" />
        @endif
        <x-carnetizacion.campo name="foto" label="Foto para la credencial" type="file" accept="image/jpeg,image/png" opcional
            :ayuda="$persona->foto ? 'Ya tiene foto registrada. Suba otra solo para reemplazarla.' : 'JPG o PNG, de frente, hasta 4 MB.'" class="ancho" />
    </div>
</fieldset>
