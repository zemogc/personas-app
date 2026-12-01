<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * bcrypt solo usa los primeros 72 bytes: una contraseña nueva más larga se guardaba y
 * luego cualquier otra con el mismo comienzo servía para entrar.
 */
class ContrasenaMasLargaQueBcryptTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(string $contrasena)
    {
        return $this->from('/register')->post('/register', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => $contrasena,
            'password_confirmation' => $contrasena,
        ]);
    }

    public function test_no_acepta_una_contrasena_nueva_de_mas_de_72_bytes(): void
    {
        $this->registrar(str_repeat('a', 72).'X')
            ->assertRedirect('/register')
            ->assertSessionHasErrors('password');

        // 37 eñes son 37 caracteres pero 74 bytes.
        $this->registrar(str_repeat('ñ', 37))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'ana@example.com']);
    }

    public function test_acepta_una_contrasena_de_72_bytes(): void
    {
        $this->registrar(str_repeat('a', 72))->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_quien_ya_tiene_una_contrasena_larga_puede_entrar(): void
    {
        $larga = str_repeat('a', 80);
        $user = User::factory()->create(['password' => Hash::make($larga)]);

        $this->post('/login', ['email' => $user->email, 'password' => $larga])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }
}
