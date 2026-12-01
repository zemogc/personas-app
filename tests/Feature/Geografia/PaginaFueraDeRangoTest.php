<?php

namespace Tests\Feature\Geografia;

use App\Models\Comuna;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Una página que ya no existe (enlace guardado, o la última página quedó vacía tras borrar su
 * único registro) mostraba «No hay registros» o «No hay resultados» aunque sí los hubiera.
 */
class PaginaFueraDeRangoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, class-string<Model>, string}>
     */
    public static function recursos(): array
    {
        return [
            'países' => ['paises', Pais::class, 'pais_nomb'],
            'departamentos' => ['departamentos', Departamento::class, 'depa_nomb'],
            'municipios' => ['municipios', Municipio::class, 'muni_nomb'],
            'comunas' => ['comunas', Comuna::class, 'comu_nomb'],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['geografia.por_pagina' => 2]);
        $this->actingAs(User::factory()->create());
    }

    #[DataProvider('recursos')]
    public function test_una_pagina_inexistente_lleva_a_la_ultima(string $ruta, string $modelo, string $nombre)
    {
        $modelo::factory()->count(3)->create();

        $this->get(route("{$ruta}.index", ['page' => 9]))
            ->assertRedirect(route("{$ruta}.index", ['page' => 2]));
    }

    #[DataProvider('recursos')]
    public function test_conserva_la_busqueda_al_volver_a_la_ultima_pagina(string $ruta, string $modelo, string $nombre)
    {
        $modelo::factory()->create([$nombre => 'Zafiro Norte']);
        $modelo::factory()->create([$nombre => 'Zafiro Sur']);
        $modelo::factory()->create([$nombre => 'Zafiro Este']);

        $this->get(route("{$ruta}.index", ['q' => 'zafiro', 'page' => 5]))
            ->assertRedirect(route("{$ruta}.index", ['q' => 'zafiro', 'page' => 2]));
    }

    #[DataProvider('recursos')]
    public function test_sin_registros_no_redirige(string $ruta, string $modelo, string $nombre)
    {
        $this->get(route("{$ruta}.index", ['page' => 3]))
            ->assertOk()
            ->assertSee('No hay registros.');

        $modelo::factory()->create([$nombre => 'Rubí']);

        $this->get(route("{$ruta}.index", ['q' => 'zafiro', 'page' => 3]))
            ->assertOk()
            ->assertSee('No hay resultados para «zafiro».', false);
    }
}
