<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NombreRepetidoEnElMismoPadreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    /** Dos «Antioquia (Colombia)» quedaban indistinguibles en el selector de departamento. */
    public function test_no_se_repite_un_departamento_en_el_mismo_pais()
    {
        $col = Pais::factory()->create(['pais_codi' => 'COL', 'pais_nomb' => 'Colombia']);
        Pais::factory()->create(['pais_codi' => 'PER', 'pais_nomb' => 'Perú']);
        Departamento::factory()->for($col)->create(['depa_nomb' => 'Antioquia']);
        $valle = Departamento::factory()->for($col)->create(['depa_nomb' => 'Valle del Cauca']);

        $this->post(route('departamentos.store'), ['depa_nomb' => '  ANTIOQUIA ', 'pais_codi' => 'COL'])
            ->assertSessionHasErrors('depa_nomb');
        $this->put(route('departamentos.update', $valle), ['depa_nomb' => 'antioquia', 'pais_codi' => 'COL'])
            ->assertSessionHasErrors('depa_nomb');
        $this->assertSame('Valle del Cauca', $valle->fresh()->depa_nomb);

        // En otro país el nombre sí se puede usar, y guardar el propio nombre sigue funcionando
        $this->post(route('departamentos.store'), ['depa_nomb' => 'Antioquia', 'pais_codi' => 'PER'])
            ->assertSessionHasNoErrors();
        $this->put(route('departamentos.update', $valle), ['depa_nomb' => 'VALLE DEL CAUCA', 'pais_codi' => 'COL'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tb_departamento', 3);
    }

    public function test_no_se_repite_un_municipio_en_el_mismo_departamento()
    {
        $valle = Departamento::factory()->create(['depa_nomb' => 'Valle del Cauca']);
        $antioquia = Departamento::factory()->create(['depa_nomb' => 'Antioquia']);
        Municipio::factory()->create(['muni_nomb' => 'La Unión', 'depa_codi' => $valle->depa_codi]);
        $cali = Municipio::factory()->create(['muni_nomb' => 'Cali', 'depa_codi' => $valle->depa_codi]);

        $this->post(route('municipios.store'), ['muni_nomb' => 'la  unión', 'depa_codi' => $valle->depa_codi])
            ->assertSessionHasErrors('muni_nomb');
        $this->put(route('municipios.update', $cali), ['muni_nomb' => 'La Unión', 'depa_codi' => $valle->depa_codi])
            ->assertSessionHasErrors('muni_nomb');
        $this->assertSame('Cali', $cali->fresh()->muni_nomb);

        // «La Unión» existe en varios departamentos: en otro sí se acepta
        $this->post(route('municipios.store'), ['muni_nomb' => 'La Unión', 'depa_codi' => $antioquia->depa_codi])
            ->assertSessionHasNoErrors();
        $this->put(route('municipios.update', $cali), ['muni_nomb' => 'Santiago de Cali', 'depa_codi' => $valle->depa_codi])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tb_municipio', 3);
    }
}
