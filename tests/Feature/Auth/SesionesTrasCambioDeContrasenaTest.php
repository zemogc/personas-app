<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Cambiar o restablecer la contraseña no cerraba las demás sesiones: quien tuviera una
 * sesión abierta (otro navegador, un equipo prestado, una cookie robada) seguía viendo
 * y, si era administrador, modificando los catálogos con la contraseña ya cambiada.
 */
class SesionesTrasCambioDeContrasenaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cambiar_la_contrasena_cierra_las_otras_sesiones_y_conserva_la_propia()
    {
        $user = User::factory()->create();

        $otroEquipo = $this->iniciarSesion($user);
        $esteEquipo = $this->iniciarSesion($user);

        $this->usarSesion($esteEquipo)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'clave-nueva-123',
                'password_confirmation' => 'clave-nueva-123',
            ])
            ->assertSessionHasNoErrors();
        $esteEquipo = session()->all();

        $this->usarSesion($otroEquipo)->get(route('paises.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->usarSesion($esteEquipo)->get(route('paises.index'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_restablecer_la_contrasena_por_correo_cierra_las_sesiones_abiertas()
    {
        Notification::fake();
        $user = User::factory()->create();

        $otroEquipo = $this->iniciarSesion($user);

        $this->usarSesion([]);
        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'clave-nueva-123',
                'password_confirmation' => 'clave-nueva-123',
            ])->assertSessionHasNoErrors();

            return true;
        });

        $this->usarSesion($otroEquipo)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * @return array<string, mixed> Estado de la sesión recién iniciada.
     */
    private function iniciarSesion(User $user): array
    {
        $this->usarSesion([]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);

        return session()->all();
    }

    /**
     * Simula otro navegador: reemplaza la sesión y obliga al guard a releer el usuario de ella.
     *
     * @param  array<string, mixed>  $estado
     */
    private function usarSesion(array $estado): static
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return $this->withSession($estado);
    }
}
