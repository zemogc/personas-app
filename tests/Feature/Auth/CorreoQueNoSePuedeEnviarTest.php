<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La regla 'email' acepta comentarios del RFC 5322 («juan(comentario)@example.com»), pero
 * Symfony Mime los rechaza al construir el destinatario: pedir el enlace para restablecer
 * la contraseña de esa cuenta respondía 500 (RfcComplianceException).
 */
class CorreoQueNoSePuedeEnviarTest extends TestCase
{
    use RefreshDatabase;

    private const CORREO = 'juan(comentario)@example.com';

    public function test_no_se_registra_con_un_correo_al_que_no_se_puede_enviar(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Juan',
            'email' => self::CORREO,
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
        ])->assertRedirect('/register')->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => self::CORREO]);
    }

    public function test_no_cambia_el_perfil_a_un_correo_al_que_no_se_puede_enviar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/profile')->patch('/profile', [
            'name' => $user->name,
            'email' => self::CORREO,
        ])->assertRedirect('/profile')->assertSessionHasErrors('email');

        $this->assertNotSame(self::CORREO, $user->fresh()->email);
    }

    public function test_pedir_el_enlace_de_una_cuenta_con_ese_correo_no_da_500(): void
    {
        config(['mail.from.address' => 'no-responder@example.com']);
        User::factory()->create(['email' => self::CORREO]);

        $this->from('/forgot-password')->post('/forgot-password', ['email' => self::CORREO])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');
    }

    public function test_sigue_aceptando_correos_validos_poco_comunes(): void
    {
        $this->post('/register', [
            'name' => 'Juan',
            'email' => '"juan perez"@example.com',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => '"juan perez"@example.com']);
    }
}
