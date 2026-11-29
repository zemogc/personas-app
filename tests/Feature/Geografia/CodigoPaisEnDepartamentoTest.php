<?php

namespace Tests\Feature\Geografia;

use App\Models\Departamento;
use App\Models\Pais;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El código de país se guarda en mayúsculas (PaisRequest). En MySQL (collation _ci) un
 * departamento con "col" pasaba la regla exists y la llave foránea, pero quedaba guardado
 * en minúsculas: la carga ansiosa ->with('pais') compara en PHP y no lo emparejaba con
 * "COL", así que $departamento->pais era null y el listado y el panel daban un 500.
 */
class CodigoPaisEnDepartamentoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_normaliza_el_codigo_del_pais_al_crear_y_al_editar(): void
    {
        $colombia = Pais::factory()->create(['pais_codi' => 'COL', 'pais_nomb' => 'Colombia']);
        Pais::factory()->create(['pais_codi' => 'PER', 'pais_nomb' => 'Perú']);

        $this->post(route('departamentos.store'), ['depa_nomb' => 'Antioquia', 'pais_codi' => ' col '])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('departamentos.index'));

        $departamento = Departamento::where('depa_nomb', 'Antioquia')->firstOrFail();
        $this->assertSame('COL', $departamento->pais_codi);

        $this->put(route('departamentos.update', $departamento), ['depa_nomb' => 'Antioquia', 'pais_codi' => 'per'])
            ->assertSessionHasNoErrors();
        $this->assertSame('PER', $departamento->fresh()->pais_codi);

        $this->get(route('departamentos.index'))->assertOk()->assertSee('Perú');
        $this->assertTrue($colombia->exists);
    }
}
