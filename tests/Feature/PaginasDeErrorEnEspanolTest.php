<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Las páginas de error del framework (403, 404, 419, 429, 500) traducen su texto con __(),
 * pero lang/es.json no tenía esas claves: salían en inglés.
 */
class PaginasDeErrorEnEspanolTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_lector_que_abre_el_formulario_de_alta_ve_el_403_en_espanol()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('paises.create'))
            ->assertForbidden()
            ->assertSee('Acceso denegado')
            ->assertSee('No tienes permiso para realizar esta acción.')
            ->assertDontSee('This action is unauthorized.')
            ->assertDontSee('Forbidden');
    }

    public function test_un_enlace_de_verificacion_vencido_da_un_403_en_espanol()
    {
        $user = User::factory()->unverified()->create();

        $vencido = URL::temporarySignedRoute(
            'verification.verify',
            now()->subMinute(),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)
            ->get($vencido)
            ->assertForbidden()
            ->assertSee('El enlace no es válido o ya venció.')
            ->assertDontSee('Invalid signature.');
    }

    public function test_un_registro_inexistente_da_un_404_en_espanol()
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('paises.edit', 'ZZZ'))
            ->assertNotFound()
            ->assertSee('Página no encontrada')
            ->assertDontSee('Not Found');
    }

    public function test_reenviar_la_verificacion_muchas_veces_da_un_429_en_espanol()
    {
        $user = User::factory()->unverified()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($user)->post(route('verification.send'));
        }

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertStatus(429)
            ->assertSee('Demasiadas solicitudes')
            ->assertDontSee('Too Many Requests');
    }

    public function test_un_formulario_con_la_sesion_vencida_da_un_419_en_espanol()
    {
        // En las pruebas el middleware no verifica el token CSRF: se presenta la excepción
        // que lanza cuando la sesión venció (formulario de login abierto más de 2 horas).
        $respuesta = $this->app->make(ExceptionHandler::class)
            ->render(Request::create('/login', 'POST'), new TokenMismatchException('CSRF token mismatch.'));

        $this->assertSame(419, $respuesta->getStatusCode());
        $this->assertStringContainsString('La página expiró', $respuesta->getContent());
        $this->assertStringNotContainsString('Page Expired', $respuesta->getContent());
    }

    public function test_un_error_del_servidor_se_muestra_en_espanol()
    {
        config(['app.debug' => false]);

        $respuesta = $this->app->make(ExceptionHandler::class)
            ->render(Request::create('/dashboard'), new \RuntimeException('fallo'));

        $this->assertSame(500, $respuesta->getStatusCode());
        $this->assertStringContainsString('Error del servidor', $respuesta->getContent());
        $this->assertStringNotContainsString('Server Error', $respuesta->getContent());
    }
}
