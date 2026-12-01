<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Una página que ya no existe (enlace guardado, o la última quedó vacía tras borrar) mostraba
     * «No hay registros» aunque los hubiera: se lleva a la última página, con la misma búsqueda.
     */
    protected function paginaFueraDeRango(LengthAwarePaginator $pagina): ?RedirectResponse
    {
        if ($pagina->isNotEmpty() || $pagina->total() === 0) {
            return null;
        }

        return redirect($pagina->url($pagina->lastPage()));
    }

    /**
     * Borra el registro si la llave foránea lo permite. La comprobación previa de dependientes no
     * basta: otro administrador puede crear un hijo entre la comprobación y el DELETE, y la llave
     * foránea (RESTRICT) lo rechazaba con un 500.
     */
    protected function borrarSiNoTieneDependientes(Model $registro): bool
    {
        try {
            $registro->delete();
        } catch (QueryException $e) {
            // MySQL: 1451 (fila padre con hijos). SQLite: código genérico 19, se distingue por el texto.
            if (($e->errorInfo[1] ?? null) === 1451 || str_contains($e->getMessage(), 'FOREIGN KEY constraint failed')) {
                return false;
            }

            throw $e;
        }

        return true;
    }
}
