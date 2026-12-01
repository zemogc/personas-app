<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rechaza el texto que no es UTF-8 válido antes de que llegue a la base de datos.
 *
 * Un navegador siempre envía UTF-8, pero una petición armada a mano puede traer bytes
 * sueltos (muni_nomb=%FF). Pasaban 'string' y 'max', y MySQL en modo estricto con
 * utf8mb4 los rechazaba al guardar («1366 Incorrect string value»): un 500 en lugar de
 * un error de validación. Aplica a cualquier formulario, presente o futuro.
 */
class RechazarTextoNoUtf8
{
    /**
     * Campos que nunca se guardan como texto ni se pintan: solo se comparan o se cifran.
     *
     * @var string[]
     */
    protected array $excepto = ['password', 'password_confirmation', 'current_password'];

    public function handle(Request $request, Closure $next): Response
    {
        // En un GET (búsquedas, paginación) no hay nada que guardar: se reemplazan los
        // bytes inválidos en vez de redirigir, porque volver atrás desde un GET podía
        // apuntar a la misma URL y quedar en un ciclo de redirecciones.
        if ($request->isMethodSafe()) {
            $request->query->replace($this->limpiar($request->query->all()));

            return $next($request);
        }

        $invalidos = [];

        foreach (Arr::dot(Arr::except($request->input(), $this->excepto)) as $clave => $valor) {
            if (is_string($valor) && ! mb_check_encoding($valor, 'UTF-8')) {
                // El error se asocia al campo de primer nivel, que es el que muestra el formulario.
                $invalidos[Str::before((string) $clave, '.')] = 'El campo contiene caracteres que no son texto válido.';
            }
        }

        if ($invalidos) {
            throw ValidationException::withMessages($invalidos);
        }

        return $next($request);
    }

    /**
     * @param  array<mixed>  $datos
     * @return array<mixed>
     */
    private function limpiar(array $datos): array
    {
        array_walk_recursive($datos, function (&$valor) {
            if (is_string($valor) && ! mb_check_encoding($valor, 'UTF-8')) {
                $valor = mb_scrub($valor, 'UTF-8');
            }
        });

        return $datos;
    }
}
