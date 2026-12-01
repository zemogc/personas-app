<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Vuelve al listado con la búsqueda y la página en las que estaba el usuario.
 *
 * Antes, guardar o eliminar redirigía siempre a la primera página sin filtro: quien
 * depuraba la página 3 de «Valle» tenía que volver a buscar y paginar tras cada cambio.
 */
trait RecuerdaElListado
{
    /**
     * Recuerda la búsqueda y la página del listado que se acaba de abrir. Si la página
     * ya no tiene registros (se borró el último de la última página), redirige a la
     * última que sí existe en lugar de mostrar «No hay registros».
     */
    protected function recordarListado(Request $request, string $recurso, LengthAwarePaginator $pagina): ?RedirectResponse
    {
        $q = $request->query('q');

        if ($pagina->isEmpty() && $pagina->currentPage() > 1) {
            return redirect()->route("{$recurso}.index", $this->estadoDelListado($q, $pagina->lastPage()));
        }

        $request->session()->put("listado.{$recurso}", $this->estadoDelListado($q, $pagina->currentPage()));

        return null;
    }

    protected function volverAlListado(string $recurso): RedirectResponse
    {
        return redirect()->route("{$recurso}.index", session("listado.{$recurso}", []));
    }

    /**
     * @return array{q?: string, page?: int}
     */
    private function estadoDelListado(mixed $q, int $pagina): array
    {
        return array_filter([
            'q' => is_string($q) && $q !== '' ? $q : null,
            'page' => $pagina > 1 ? $pagina : null,
        ]);
    }
}
