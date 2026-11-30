<?php

namespace Tests\Feature\Geografia;

use App\Models\Comuna;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Dos registros con el mismo nombre dentro del mismo padre salían idénticos en los
 * selectores («Antioquia», «Antioquia»): no había forma de saber cuál elegir.
 */
class NombreRepetidoEnElMismoPadreTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, class-string<Model>, string, string}>
     */
    public static function recursos(): array
    {
        return [
            'departamentos' => ['departamentos', Departamento::class, 'depa_nomb', 'pais_codi'],
            'municipios' => ['municipios', Municipio::class, 'muni_nomb', 'depa_codi'],
            'comunas' => ['comunas', Comuna::class, 'comu_nomb', 'muni_codi'],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    #[DataProvider('recursos')]
    public function test_no_crea_un_nombre_repetido_en_el_mismo_padre(string $ruta, string $modelo, string $nombre, string $padre)
    {
        $existente = $modelo::factory()->create([$nombre => 'San José']);

        // Mismo nombre con otras mayúsculas y espacios: en el selector se ven iguales.
        $this->post(route("{$ruta}.store"), [$nombre => '  san   JOSÉ ', $padre => $existente->{$padre}])
            ->assertSessionHasErrors($nombre);

        $this->assertSame(1, $modelo::where($padre, $existente->{$padre})->count());
    }

    #[DataProvider('recursos')]
    public function test_permite_el_mismo_nombre_en_otro_padre(string $ruta, string $modelo, string $nombre, string $padre)
    {
        $modelo::factory()->create([$nombre => 'San José']);
        $otroPadre = $modelo::factory()->create()->{$padre};

        $this->post(route("{$ruta}.store"), [$nombre => 'San José', $padre => $otroPadre])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $modelo::where($nombre, 'San José')->count());
    }

    #[DataProvider('recursos')]
    public function test_al_editar_no_toma_el_nombre_de_un_hermano(string $ruta, string $modelo, string $nombre, string $padre)
    {
        $hermano = $modelo::factory()->create([$nombre => 'San José']);
        $registro = $modelo::factory()->create([$nombre => 'Otro', $padre => $hermano->{$padre}]);

        $this->put(route("{$ruta}.update", $registro), [$nombre => 'SAN JOSÉ', $padre => $hermano->{$padre}])
            ->assertSessionHasErrors($nombre);

        $this->assertSame('Otro', $registro->fresh()->{$nombre});
    }

    #[DataProvider('recursos')]
    public function test_al_editar_no_lo_mueve_a_un_padre_con_el_mismo_nombre(string $ruta, string $modelo, string $nombre, string $padre)
    {
        $enDestino = $modelo::factory()->create([$nombre => 'San José']);
        $registro = $modelo::factory()->create([$nombre => 'San José']);

        $this->put(route("{$ruta}.update", $registro), [$nombre => 'San José', $padre => $enDestino->{$padre}])
            ->assertSessionHasErrors($nombre);

        $this->assertNotEquals($enDestino->{$padre}, $registro->fresh()->{$padre});
    }

    #[DataProvider('recursos')]
    public function test_al_editar_conserva_su_propio_nombre(string $ruta, string $modelo, string $nombre, string $padre)
    {
        $registro = $modelo::factory()->create([$nombre => 'San José']);

        $this->put(route("{$ruta}.update", $registro), [$nombre => 'San José', $padre => $registro->{$padre}])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route("{$ruta}.index"));
    }
}
