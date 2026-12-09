@props(['name', 'label', 'type' => 'text', 'value' => null, 'opcional' => false, 'ayuda' => null, 'id' => null])
@php
    $id ??= str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $clave = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($clave);
@endphp
<div class="campo {{ $error ? 'con-error' : '' }} {{ $attributes->get('class') }}">
    <label for="{{ $id }}">{{ $label }} @if ($opcional)<span class="opcional">(opcional)</span>@endif</label>
    @if ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif {{ $attributes->except('class') }}>{{ $slot }}</select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif {{ $attributes->except('class') }}>{{ old($clave, $value) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'file' && $type !== 'password') value="{{ old($clave, $value) }}" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($ayuda) aria-describedby="{{ $id }}-ayuda" @endif {{ $attributes->except('class') }}>
    @endif
    @if ($error)
        <span class="error" id="{{ $id }}-error">{{ $error }}</span>
    @elseif ($ayuda)
        <span class="ayuda" id="{{ $id }}-ayuda">{{ $ayuda }}</span>
    @endif
</div>
