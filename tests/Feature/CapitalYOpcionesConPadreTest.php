<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CapitalYOpcionesConPadreTest extends TestCase
{
    use RefreshDatabase;

    private function escenario(): array
    {
        $col = Pais::factory()->create(['pais_codi' => 'COL', 'pais_nomb' => 'Colombia']);
        $per = Pais::factory()->create(['pais_codi' => 'PER', 'pais_nomb' => 'Perú']);
        $dc = Departamento::factory()->create(['depa_nomb' => 'Bogotá D.C.', 'pais_codi' => 'COL']);
        $lima = Departamento::factory()->create(['depa_nomb' => 'Lima', 'pais_codi' => 'PER']);
        $bogota = Municipio::factory()->create(['muni_nomb' => 'Bogotá', 'depa_codi' => $dc->depa_codi]);
        $col->update(['pais_capi' => $bogota->muni_codi]);

        return [$col, $per, $dc, $lima, $bogota];
    }

    // Mover el municipio capital a un departamento de otro país.
    public function test_mover_municipio_capital_a_otro_pais()
    {
        [$col, , , $lima, $bogota] = $this->escenario();
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('municipios.update', $bogota), [
            'muni_nomb' => 'Bogotá', 'depa_codi' => $lima->depa_codi,
        ]);

        $capital = $col->fresh()->capital;
        $this->assertTrue(
            $capital === null || $capital->departamento->pais_codi === 'COL',
            "La capital de Colombia quedó en {$capital?->departamento->pais->pais_nomb}"
        );
    }

    // Mover a otro país el departamento que contiene la capital.
    public function test_mover_departamento_con_capital_a_otro_pais()
    {
        [$col, , $dc] = $this->escenario();
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('departamentos.update', $dc), [
            'depa_nomb' => 'Bogotá D.C.', 'pais_codi' => 'PER',
        ]);

        $capital = $col->fresh()->capital;
        $this->assertTrue(
            $capital === null || $capital->departamento->pais_codi === 'COL',
            "La capital de Colombia quedó en {$capital?->departamento->pais->pais_nomb}"
        );
    }

    // Formulario real del navegador: POST + _method=PUT en paises.update.
    public function test_form_real_put_pais()
    {
        $this->actingAs(User::factory()->admin()->create());
        Pais::factory()->create(['pais_codi' => 'COL', 'pais_nomb' => 'Colombia']);

        $this->post(route('paises.update', 'COL'), ['_method' => 'PUT', 'pais_nomb' => 'Colombia 2'])
            ->assertSessionHasNoErrors()->assertRedirect(route('paises.index'));
        $this->assertDatabaseHas('tb_pais', ['pais_codi' => 'COL', 'pais_nomb' => 'Colombia 2']);
    }

    // Nombre de perfil en blanco.
    public function test_perfil_nombre_vacio()
    {
        $u = User::factory()->create(['name' => 'Ana']);
        $this->actingAs($u)->patch('/profile', ['name' => '   ', 'email' => $u->email])
            ->assertSessionHasErrors('name');
    }

    // Formulario de país: dos municipios con el mismo nombre en departamentos distintos.
    public function test_select_capital_distingue_homonimos()
    {
        $this->actingAs(User::factory()->admin()->create());
        $valle = Departamento::factory()->create(['depa_nomb' => 'Valle del Cauca']);
        $ant = Departamento::factory()->create(['depa_nomb' => 'Antioquia']);
        Municipio::factory()->create(['muni_nomb' => 'La Unión', 'depa_codi' => $valle->depa_codi]);
        Municipio::factory()->create(['muni_nomb' => 'La Unión', 'depa_codi' => $ant->depa_codi]);

        $html = $this->get(route('comunas.create'))->getContent();
        preg_match_all('/<option value="\d+"[^>]*>([^<]*)<\/option>/', $html, $m);
        $this->assertCount(count($m[1]), array_unique($m[1]), 'Opciones duplicadas: '.implode(' | ', $m[1]));
    }
}
