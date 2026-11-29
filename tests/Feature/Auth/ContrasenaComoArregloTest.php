<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Una contraseña o un token enviados como arreglo (campo[]=x) llegaban a password_verify()
 * y respondían un 500 (TypeError) en lugar de un error de validación.
 */
class ContrasenaComoArregloTest extends TestCase
{
    use RefreshDatabase;

    public function test_cambiar_la_contrasena_con_la_actual_como_arreglo_no_da_500(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => ['password'],
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
    }

    public function test_eliminar_la_cuenta_con_la_contrasena_como_arreglo_no_da_500(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', ['password' => ['password']])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotNull($user->fresh());
    }

    public function test_confirmar_la_contrasena_como_arreglo_no_da_500(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/confirm-password')
            ->post('/confirm-password', ['password' => ['password']])
            ->assertRedirect('/confirm-password')
            ->assertSessionHasErrors('password');
    }

    public function test_restablecer_con_el_token_como_arreglo_no_da_500(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->from('/reset-password/'.$token)
            ->post('/reset-password', [
                'token' => [$token],
                'email' => $user->email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/reset-password/'.$token)
            ->assertSessionHasErrors('token');
    }
}
