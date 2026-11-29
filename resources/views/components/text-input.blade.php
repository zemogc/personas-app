@props(['disabled' => false])

@php
    // old() devuelve un arreglo si se envió campo[]=x: pintarlo como value daba un 500.
    if (is_array($attributes->get('value'))) {
        $attributes = $attributes->except('value');
    }
@endphp

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm']) !!}>
