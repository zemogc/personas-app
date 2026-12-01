<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Límites de bcrypt (password_hash) sobre la contraseña en texto plano.
 *
 * - Un byte nulo hace que password_hash() lance ValueError: registrarse, cambiar o
 *   restablecer la contraseña (y entrar cuando el hash se re-calcula) daba un 500.
 * - Solo se usan los primeros 72 bytes: una contraseña nueva más larga se aceptaba y
 *   luego cualquier final servía para entrar. No se limita al entrar, para no dejar
 *   fuera a quien ya tiene una contraseña larga.
 */
class ContrasenaBcrypt implements ValidationRule
{
    public const MAX_BYTES = 72;

    public function __construct(private bool $limitarLongitud = true) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (str_contains($value, "\0")) {
            $fail('La :attribute no puede contener caracteres nulos.');
        } elseif ($this->limitarLongitud && strlen($value) > self::MAX_BYTES) {
            $fail('La :attribute no puede superar '.self::MAX_BYTES.' bytes (las letras con tilde, la eñe y los emojis ocupan más de uno).');
        }
    }
}
