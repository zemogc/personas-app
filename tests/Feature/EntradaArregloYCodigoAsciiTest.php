<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntradaArregloYCodigoAsciiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * La validación rechaza campo[]=x (302), pero el formulario al que vuelve pintaba
     * old('campo') —un arreglo— en <x-text-input> y respondía 500.
     */
    public function test_login_con_email_como_arreglo_vuelve_al_formulario_sin_500()
    {
        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login'), ['email' => ['x@example.com'], 'password' => 'x'])
            ->assertOk()
            ->assertSee('email');
    }

    public function test_crear_pais_con_nombre_como_arreglo_vuelve_al_formulario_sin_500()
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->from(route('paises.create'))
            ->followingRedirects()
            ->post(route('paises.store'), ['pais_codi' => 'COL', 'pais_nomb' => ['Colombia']])
            ->assertOk();
    }

    /** 'alpha' acepta letras Unicode y strtoupper() no las convierte: 'ñab' quedaba como 'ñAB'. */
    public function test_rechaza_un_codigo_de_pais_con_letras_no_ascii()
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('paises.store'), ['pais_codi' => 'ñab', 'pais_nomb' => 'Otro'])
            ->assertSessionHasErrors('pais_codi');

        $this->assertDatabaseCount('tb_pais', 0);
    }
}
