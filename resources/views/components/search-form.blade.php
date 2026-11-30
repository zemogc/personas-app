@props(['action', 'placeholder' => 'Buscar...'])

{{-- Solo la query string: es lo único que el controlador limpia y usa para filtrar. request('q')
     también lee un cuerpo JSON (?q=x con {"q": [..]}) y pintar ese arreglo daba un 500. --}}

<form method="GET" action="{{ $action }}" role="search" {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <label for="q" class="sr-only">Buscar</label>
    <x-text-input id="q" name="q" type="search" class="block w-full sm:w-80" :value="request()->query('q')" :placeholder="$placeholder" />
    <x-secondary-button type="submit">Buscar</x-secondary-button>
    @if (filled(request()->query('q')))
        <a href="{{ $action }}" class="text-sm text-gray-600 hover:text-gray-900 whitespace-nowrap">Limpiar</a>
    @endif
</form>
