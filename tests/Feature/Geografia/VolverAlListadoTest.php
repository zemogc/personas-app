<?php

namespace Tests\Feature\Geografia;

use App\Models\Comuna;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Guardar o eliminar vuelve al listado con la búsqueda y la página en que estaba el usuario.
 */
class VolverAlListadoTest extends TestCase
{
    use RefreshDatabase;

    public static function recursos(): array
    {
        return [
            'paises' => ['paises', Pais::class, 'pais_nomb'],
            'departamentos' => ['departamentos', Departamento::class, 'depa_nomb'],
            'municipios' => ['municipios', Municipio::class, 'muni_nomb'],
            'comunas' => ['comunas', Comuna::class, 'comu_nomb'],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['geografia.por_pagina' => 1]);
        $this->actingAs(User::factory()->admin()->create());
    }

    #[DataProvider('recursos')]
    public function test_eliminar_vuelve_a_la_busqueda_y_la_pagina(string $ruta, string $modelo, string $nombre)
    {
        $modelo::factory()->create([$nombre => 'Zafiro A']);
        $segundo = $modelo::factory()->create([$nombre => 'Zafiro B']);
        $modelo::factory()->create([$nombre => 'Zafiro C']);
        $modelo::factory()->create([$nombre => 'Rubí']);
        $listado = route("{$ruta}.index", ['q' => 'Zafiro', 'page' => 2]);

        $this->get($listado)->assertOk()->assertSee('Zafiro B');

        $this->delete(route("{$ruta}.destroy", $segundo))
            ->assertRedirect($listado)
            ->assertSessionHas('success');
    }

    #[DataProvider('recursos')]
    public function test_guardar_y_cancelar_vuelven_a_la_busqueda_y_la_pagina(string $ruta, string $modelo, string $nombre)
    {
        $modelo::factory()->create([$nombre => 'Zafiro A']);
        $segundo = $modelo::factory()->create([$nombre => 'Zafiro B']);
        $listado = route("{$ruta}.index", ['q' => 'Zafiro', 'page' => 2]);

        $this->get($listado)->assertOk();

        $this->get(route("{$ruta}.edit", $segundo))
            ->assertOk()
            ->assertSee('href="'.e($listado).'"', false);

        $datos = $segundo->only($segundo->getFillable());
        unset($datos['pais_codi']);
        if ($modelo === Departamento::class) {
            $datos['pais_codi'] = $segundo->pais_codi;
        }
        $datos[$nombre] = 'Zafiro Bis';

        $this->put(route("{$ruta}.update", $segundo), $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect($listado);
    }

    #[DataProvider('recursos')]
    public function test_una_pagina_que_ya_no_existe_lleva_a_la_ultima(string $ruta, string $modelo, string $nombre)
    {
        $modelo::factory()->create([$nombre => 'Zafiro A']);
        $ultimo = $modelo::factory()->create([$nombre => 'Zafiro B']);

        $this->get(route("{$ruta}.index", ['q' => 'Zafiro', 'page' => 2]))->assertOk();

        // Se borra el único registro de la última página: volver a ella mostraba
        // «No hay registros» aunque la búsqueda sí tiene resultados.
        $this->delete(route("{$ruta}.destroy", $ultimo))
            ->assertRedirect(route("{$ruta}.index", ['q' => 'Zafiro', 'page' => 2]));

        $this->get(route("{$ruta}.index", ['q' => 'Zafiro', 'page' => 2]))
            ->assertRedirect(route("{$ruta}.index", ['q' => 'Zafiro']));

        $this->get(route("{$ruta}.index", ['page' => 7]))
            ->assertRedirect(route("{$ruta}.index"));
    }

    public function test_abrir_el_listado_sin_filtro_olvida_la_busqueda_anterior()
    {
        Municipio::factory()->create(['muni_nomb' => 'Zafiro A']);
        $municipio = Municipio::factory()->create(['muni_nomb' => 'Zafiro B']);

        $this->get(route('municipios.index', ['q' => 'Zafiro', 'page' => 2]))->assertOk();
        $this->get(route('municipios.index'))->assertOk();

        $this->delete(route('municipios.destroy', $municipio))
            ->assertRedirect(route('municipios.index'));
    }

    public function test_crear_vuelve_a_la_busqueda()
    {
        $departamento = Departamento::factory()->create();
        $listado = route('municipios.index', ['q' => 'Zafiro']);

        $this->get($listado)->assertOk();

        $this->post(route('municipios.store'), ['muni_nomb' => 'Zafiro', 'depa_codi' => $departamento->depa_codi])
            ->assertSessionHasNoErrors()
            ->assertRedirect($listado);
    }
}
