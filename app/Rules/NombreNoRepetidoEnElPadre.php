<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * El nombre no se repite dentro del mismo padre (departamento en su país, municipio en su
 * departamento, comuna en su municipio): dos «Antioquia» en Colombia salían idénticos en el
 * selector de departamento y no había forma de saber cuál elegir. En padres distintos el
 * nombre sí se puede repetir (hay homónimos reales).
 *
 * Se compara en PHP sin distinguir mayúsculas ni espacios repetidos para que SQLite y MySQL
 * (collation _ci) se comporten igual.
 */
class NombreNoRepetidoEnElPadre implements ValidationRule
{
    /**
     * @param  class-string<Model>  $modelo
     */
    public function __construct(
        private string $modelo,
        private string $columnaPadre,
        private mixed $padre,
        private ?Model $actual,
        private string $mensaje,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Un padre que no es escalar ya lo rechazan sus propias reglas.
        if (! is_string($value) || ! is_scalar($this->padre)) {
            return;
        }

        $repetido = $this->modelo::query()
            ->where($this->columnaPadre, $this->padre)
            ->when($this->actual, fn ($query, Model $actual) => $query->whereKeyNot($actual->getKey()))
            ->pluck($attribute)
            ->contains(fn ($nombre) => self::normalizar($nombre) === self::normalizar($value));

        if ($repetido) {
            $fail($this->mensaje);
        }
    }

    private static function normalizar(string $nombre): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($nombre)));
    }
}
