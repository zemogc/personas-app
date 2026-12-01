<?php

namespace Tests\Feature\Auth;

use App\Models\Pais;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * La verificación de correo estaba a medio conectar: la ruta del panel pedía 'verified' y la
 * pantalla /verify-email decía «te acabamos de enviar un enlace», pero User no implementaba
 * MustVerifyEmail: al registrarse no se enviaba ningún correo y 'verified' dejaba pasar a todos.
 */
class VerificacionDeCorreoObligatoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_al_registrarse_se_envia_el_enlace_de_verificacion()
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        Notification::assertSentTo(User::where('email', 'ana@example.com')->firstOrFail(), VerifyEmail::class);
    }

    public function test_sin_verificar_no_entra_al_panel_ni_a_los_catalogos()
    {
        $pais = Pais::factory()->create();
        $this->actingAs(User::factory()->admin()->unverified()->create());

        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('paises.index'))->assertRedirect(route('verification.notice'));
        $this->delete(route('paises.destroy', $pais))->assertRedirect(route('verification.notice'));

        $this->assertModelExists($pais);
    }

    public function test_sin_verificar_puede_corregir_su_correo_en_el_perfil()
    {
        $this->actingAs(User::factory()->unverified()->create());

        $this->get(route('profile.edit'))->assertOk()->assertSee(route('verification.send'));
        $this->patch(route('profile.update'), ['name' => 'Ana', 'email' => 'nuevo@example.com'])
            ->assertSessionHasNoErrors();
    }

    public function test_al_verificar_entra_al_panel_y_a_los_catalogos()
    {
        $user = User::factory()->unverified()->create();
        $enlace = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($enlace);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('paises.index'))->assertOk();
    }
}
