<?php

namespace Tests\Feature;

use App\Models\Comuna;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CapitalNombreYOrdenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    /** Con los datos del seeder, al editar Perú se podía elegir Bogotá como su capital. */
    public function test_no_se_asigna_como_capital_un_municipio_de_otro_pais()
    {
        $col = Pais::factory()->create(['pais_codi' => 'COL', 'pais_nomb' => 'Colombia']);
        $per = Pais::factory()->create(['pais_codi' => 'PER', 'pais_nomb' => 'Perú']);
        $bogota = Municipio::factory()->for(Departamento::factory()->for($col))->create(['muni_nomb' => 'Bogotá']);
        $lima = Municipio::factory()->for(Departamento::factory()->for($per))->create(['muni_nomb' => 'Lima']);

        $this->put(route('paises.update', $per), ['pais_nomb' => 'Perú', 'pais_capi' => $bogota->muni_codi])
            ->assertSessionHasErrors(['pais_capi' => 'El municipio capital debe ser un municipio de este país.']);
        $this->post(route('paises.store'), ['pais_codi' => 'ECU', 'pais_nomb' => 'Ecuador', 'pais_capi' => $bogota->muni_codi])
            ->assertSessionHasErrors('pais_capi');

        $this->assertNull($per->fresh()->pais_capi);
        $this->assertDatabaseMissing('tb_pais', ['pais_codi' => 'ECU']);

        // Un municipio propio sí se acepta.
        $this->put(route('paises.update', $per), ['pais_nomb' => 'Perú', 'pais_capi' => $lima->muni_codi])
            ->assertSessionHasNoErrors();
        $this->assertSame($lima->muni_codi, $per->fresh()->pais_capi);
    }

    public function test_el_formulario_solo_ofrece_municipios_del_pais()
    {
        $col = Pais::factory()->create(['pais_codi' => 'COL', 'pais_nomb' => 'Colombia']);
        $per = Pais::factory()->create(['pais_codi' => 'PER', 'pais_nomb' => 'Perú']);
        Municipio::factory()->for(Departamento::factory()->for($col))->create(['muni_nomb' => 'Bogotá']);
        Municipio::factory()->for(Departamento::factory()->for($per))->create(['muni_nomb' => 'Lima']);

        $this->get(route('paises.edit', $per))->assertOk()->assertSee('Lima')->assertDontSee('Bogotá');
        $this->get(route('paises.create'))->assertOk()->assertDontSee('Lima')->assertDontSee('Bogotá');
    }

    /** Dos «Colombia» quedaban indistinguibles en el selector de país del departamento. */
    public function test_no_se_repite_el_nombre_de_un_pais_con_otras_mayusculas()
    {
        Pais::factory()->create(['pais_codi' => 'COL', 'pais_nomb' => 'Colombia']);
        $per = Pais::factory()->create(['pais_codi' => 'PER', 'pais_nomb' => 'Perú']);

        $this->post(route('paises.store'), ['pais_codi' => 'CCC', 'pais_nomb' => '  COLOMBIA '])
            ->assertSessionHasErrors('pais_nomb');
        $this->put(route('paises.update', $per), ['pais_nomb' => 'colombia'])
            ->assertSessionHasErrors('pais_nomb');
        $this->assertDatabaseCount('tb_pais', 2);

        // Guardar el país con su propio nombre (u otras mayúsculas) sigue funcionando.
        $this->put(route('paises.update', $per), ['pais_nomb' => 'PERÚ'])->assertSessionHasNoErrors();
    }

    /**
     * Con nombres repetidos, ORDER BY nombre no fija el orden entre ellos y MySQL puede
     * devolverlos distinto en cada página (filas repetidas u omitidas al paginar).
     */
    public function test_los_listados_desempatan_por_la_llave()
    {
        Comuna::factory()->create();
        $consultas = [];
        DB::listen(function ($q) use (&$consultas) {
            if (str_contains($q->sql, ' limit ')) {
                $consultas[] = $q->sql;
            }
        });

        foreach (['paises' => 'pais_codi', 'departamentos' => 'depa_codi', 'municipios' => 'muni_codi', 'comunas' => 'comu_codi'] as $recurso => $llave) {
            $consultas = [];
            $this->get(route("{$recurso}.index"))->assertOk();

            $this->assertCount(1, $consultas, $recurso);
            $this->assertMatchesRegularExpression("/order by .*\"{$llave}\" asc limit/", $consultas[0], $recurso);
        }
    }

    public function test_paises_homonimos_salen_en_orden_de_codigo()
    {
        config(['geografia.por_pagina' => 1]);
        Pais::factory()->create(['pais_codi' => 'ZZZ', 'pais_nomb' => 'Igual']);
        Pais::factory()->create(['pais_codi' => 'AAA', 'pais_nomb' => 'Igual']);

        $this->get(route('paises.index'))
            ->assertViewHas('paises', fn ($pagina) => $pagina->pluck('pais_codi')->all() === ['AAA']);
    }
}
