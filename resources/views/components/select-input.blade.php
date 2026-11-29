@props(['options' => [], 'selected' => null, 'placeholder' => 'Seleccione una opción'])

<select {!! $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm']) !!}>
    <option value="">{{ $placeholder }}</option>
    @foreach ($options as $value => $label)
        <option value="{{ $value }}" @selected(is_scalar($selected) && (string) $value === (string) $selected)>{{ $label }}</option>
    @endforeach
</select>
