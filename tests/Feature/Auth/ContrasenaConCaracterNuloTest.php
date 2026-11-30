<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Una contraseña con un byte nulo (password=secreto123%00) llegaba a password_hash(), que
 * lanza ValueError con bcrypt: el registro, el cambio y el restablecimiento respondían 500.
 */
class ContrasenaConCaracterNuloTest extends TestCase
{
    use RefreshDatabase;

    private const CON_NULO = "secreto123\0";

    public function test_registrarse_con_un_caracter_nulo_es_un_error_de_validacion(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => self::CON_NULO,
            'password_confirmation' => self::CON_NULO,
        ])->assertRedirect('/register')->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ana@example.com']);
    }

    public function test_cambiar_la_contrasena_por_una_con_caracter_nulo_es_un_error_de_validacion(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => self::CON_NULO,
            'password_confirmation' => self::CON_NULO,
        ])->assertRedirect('/profile')->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_restablecer_con_una_contrasena_con_caracter_nulo_es_un_error_de_validacion(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->from('/reset-password/'.$token)->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => self::CON_NULO,
            'password_confirmation' => self::CON_NULO,
        ])->assertRedirect('/reset-password/'.$token)->assertSessionHasErrors('password');
    }

    /**
     * El hash del factory usa coste 10 y las pruebas 4: al entrar se re-calcula con la
     * contraseña enviada (password_verify ignora lo que sigue al nulo) y daba 500.
     */
    public function test_entrar_con_un_caracter_nulo_es_un_error_de_validacion(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => "password\0",
        ])->assertRedirect('/login')->assertSessionHasErrors('password');

        $this->assertGuest();
    }
}
