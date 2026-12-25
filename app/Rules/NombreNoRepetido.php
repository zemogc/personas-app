<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;

/**
 * El nombre no se repite entre los registros de la consulta (los del mismo padre), aunque
 * cambien mayúsculas o espacios. Se compara en PHP para que SQLite y MySQL (collation _ci)
 * se comporten igual, como el nombre del país en PaisRequest.
 */
class NombreNoRepetido implements ValidationRule
{
    public function __construct(private Builder $hermanos, private string $columna) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            return;
        }

        $normalizar = fn (string $nombre) => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $nombre)));

        $repetido = $this->hermanos
            ->pluck($this->columna)
            ->contains(fn ($nombre) => $normalizar((string) $nombre) === $normalizar($value));

        if ($repetido) {
            $fail('validation.unique')->translate();
        }
    }
}
