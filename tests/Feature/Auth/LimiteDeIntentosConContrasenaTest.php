<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * El login bloquea tras 5 intentos por minuto, pero confirmar la contraseña, cambiarla y
 * eliminar la cuenta también la comprueban y no tenían límite: con una sesión abierta se
 * podía adivinar la contraseña sin freno.
 */
class LimiteDeIntentosConContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private const ERROR = 'Demasiados intentos. Intenta de nuevo en';

    public function test_confirmar_la_contrasena_se_bloquea_tras_cinco_intentos()
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->from(route('password.confirm'))
                ->post(route('password.confirm'), ['password' => "intento-$i"])
                ->assertSessionHasErrors(['password' => 'La contraseña es incorrecta.']);
        }

        // Ni siquiera la contraseña correcta pasa mientras dura el bloqueo.
        $respuesta = $this->actingAs($user)->from(route('password.confirm'))
            ->post(route('password.confirm'), ['password' => 'password']);

        $respuesta->assertRedirect(route('password.confirm'))->assertSessionHasErrors('password');
        $this->assertStringStartsWith(self::ERROR, session('errors')->first('password'));
        $respuesta->assertSessionMissing('auth.password_confirmed_at');
    }

    public function test_cambiar_la_contrasena_se_bloquea_tras_cinco_intentos()
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->from(route('profile.edit'))
                ->put(route('password.update'), [
                    'current_password' => "intento-$i",
                    'password' => 'nueva-clave-123',
                    'password_confirmation' => 'nueva-clave-123',
                ])
                ->assertSessionHasErrorsIn('updatePassword', 'current_password');
        }

        $this->actingAs($user)->from(route('profile.edit'))
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'nueva-clave-123',
                'password_confirmation' => 'nueva-clave-123',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertStringStartsWith(self::ERROR, session('errors')->getBag('updatePassword')->first('current_password'));
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_eliminar_la_cuenta_se_bloquea_tras_cinco_intentos()
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->from(route('profile.edit'))
                ->delete(route('profile.destroy'), ['password' => "intento-$i"])
                ->assertSessionHasErrorsIn('userDeletion', 'password');
        }

        $this->actingAs($user)->from(route('profile.edit'))
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertStringStartsWith(self::ERROR, session('errors')->getBag('userDeletion')->first('password'));
        $this->assertNotNull($user->fresh());
    }

    public function test_los_intentos_de_las_tres_pantallas_suman_juntos()
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->from(route('password.confirm'))
                ->post(route('password.confirm'), ['password' => "intento-$i"]);
        }

        $this->actingAs($user)->from(route('profile.edit'))
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotNull($user->fresh());
    }

    public function test_el_bloqueo_es_por_usuario()
    {
        $bloqueado = User::factory()->create();
        $otro = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($bloqueado)->post(route('password.confirm'), ['password' => "intento-$i"]);
        }

        $this->actingAs($otro)
            ->post(route('password.confirm'), ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_con_la_contrasena_correcta_al_primer_intento_no_cambia_nada()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('password.confirm'), ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));
    }
}
