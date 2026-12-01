<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * password_resets guarda el enlace por correo, no por usuario. Al eliminar la cuenta o
 * cambiar el correo, el registro quedaba huérfano (con el correo de quien ya no está) y
 * durante su vigencia restablecía la contraseña de la siguiente cuenta con ese correo.
 */
class EnlaceDeRestablecimientoHuerfanoTest extends TestCase
{
    use RefreshDatabase;

    public function test_eliminar_la_cuenta_borra_su_enlace_de_restablecimiento()
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $token = $this->pedirEnlace($user);

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('password_resets', ['email' => 'ana@example.com']);
        $this->assertNoSirveParaLaCuentaNueva('ana@example.com', $token);
    }

    public function test_cambiar_el_correo_borra_el_enlace_del_correo_anterior()
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $token = $this->pedirEnlace($user);

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => 'ana.nueva@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('password_resets', ['email' => 'ana@example.com']);
        $this->assertNoSirveParaLaCuentaNueva('ana@example.com', $token);
    }

    public function test_guardar_el_perfil_sin_cambiar_el_correo_conserva_el_enlace()
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $token = $this->pedirEnlace($user);

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Ana María',
            'email' => 'ana@example.com',
        ])->assertSessionHasNoErrors();

        auth()->logout();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'clave-nueva-123',
            'password_confirmation' => 'clave-nueva-123',
        ])->assertSessionHasNoErrors();
    }

    private function pedirEnlace(User $user): string
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return $token;
    }

    private function assertNoSirveParaLaCuentaNueva(string $email, string $token): void
    {
        auth()->logout();

        // Otra persona se registra (o se cambia) a ese correo.
        $nueva = User::factory()->create(['email' => $email]);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $email,
            'password' => 'clave-del-intruso',
            'password_confirmation' => 'clave-del-intruso',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $nueva->fresh()->password));
    }
}
