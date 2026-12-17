@props(['valor'])
@php
    $texto = strtoupper(trim((string) ($valor instanceof \BackedEnum ? $valor->value : $valor)));
    $clase = match ($texto) {
        'ACTIVO' => 'chip-activo',
        'PASIVO' => 'chip-habilitado',
        'SUSPENDIDO' => 'chip-observado',
        'INACTIVO' => 'chip-inactivo',
        'BAJA', 'ANULADA' => 'chip-baja',
        'VIGENTE' => 'chip-vigente',
        'VENCIDA' => 'chip-observado',
        default => '',
    };
    $etiqueta = match ($texto) {
        'VIGENTE' => 'Credencial activa',
        'VENCIDA' => 'Credencial vencida',
        '' => 'Sin estado',
        default => ucfirst(strtolower($texto)),
    };
@endphp
<span {{ $attributes->merge(['class' => "chip {$clase}"]) }}>{{ $etiqueta }}</span>
