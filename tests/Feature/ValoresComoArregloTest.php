<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValoresComoArregloTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    // Bug A: llave foránea enviada como arreglo pasa 'exists' y revienta al guardar.
    public function test_departamento_con_pais_como_arreglo_no_da_500()
    {
        $pais = Pais::factory()->create();

        $this->post(route('departamentos.store'), [
            'depa_nomb' => 'Valle',
            'pais_codi' => [$pais->pais_codi],
        ])->assertSessionHasErrors('pais_codi');
    }

    public function test_municipio_con_departamento_como_arreglo_no_da_500()
    {
        $depa = Departamento::factory()->create();

        $this->post(route('municipios.store'), [
            'muni_nomb' => 'Cali',
            'depa_codi' => [$depa->depa_codi],
        ])->assertSessionHasErrors('depa_codi');
    }

    public function test_comuna_con_municipio_como_arreglo_no_da_500()
    {
        $muni = Municipio::factory()->create();

        $this->post(route('comunas.store'), [
            'comu_nomb' => 'Comuna 1',
            'muni_codi' => [$muni->muni_codi],
        ])->assertSessionHasErrors('muni_codi');
    }

    // Bug B: ?q[]=x en cualquier listado da TypeError (500).
    public function test_busqueda_con_q_como_arreglo_no_da_500()
    {
        foreach (['paises', 'departamentos', 'municipios', 'comunas'] as $recurso) {
            $status = $this->get(route("{$recurso}.index").'?q[]=x')->status();
            $this->assertSame(200, $status, "{$recurso}.index respondió {$status}");
        }
    }
}
