<?php

namespace Tests\Feature\Geografia;

use App\Models\Comuna;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * La llave de la URL debe ser un entero: SQLite y MySQL convierten '5.0' en 5, y MySQL
 * además '5abc', así que la ruta abría o borraba otro registro en vez de dar 404.
 */
class LlaveNoNumericaTest extends TestCase
{
    use RefreshDatabase;

    public static function recursos(): array
    {
        return [
            'departamentos' => ['departamentos', Departamento::class],
            'municipios' => ['municipios', Municipio::class],
            'comunas' => ['comunas', Comuna::class],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    #[DataProvider('recursos')]
    public function test_una_llave_con_decimales_no_abre_ni_borra_el_registro(string $ruta, string $modelo)
    {
        $registro = $modelo::factory()->create();
        $llave = $registro->getKey().'.0';

        $this->get("/{$ruta}/{$llave}/edit")->assertNotFound();
        $this->put("/{$ruta}/{$llave}", [])->assertNotFound();
        $this->delete("/{$ruta}/{$llave}")->assertNotFound();

        $this->assertModelExists($registro);
    }

    #[DataProvider('recursos')]
    public function test_una_llave_con_letras_no_llega_a_la_base_de_datos(string $ruta, string $modelo)
    {
        $registro = $modelo::factory()->create();
        $llave = $registro->getKey().'abc';

        // En MySQL "where llave = '5abc'" encuentra el registro 5: no debe ni consultarse.
        $consultas = [];
        DB::listen(function (QueryExecuted $consulta) use (&$consultas) {
            $consultas[] = $consulta->bindings;
        });

        $this->get("/{$ruta}/{$llave}/edit")->assertNotFound();
        $this->delete("/{$ruta}/{$llave}")->assertNotFound();

        $this->assertNotContains($llave, array_merge(...$consultas ?: [[]]));
        $this->assertModelExists($registro);
    }

    #[DataProvider('recursos')]
    public function test_una_llave_entera_sigue_funcionando(string $ruta, string $modelo)
    {
        $registro = $modelo::factory()->create();

        $this->get("/{$ruta}/{$registro->getKey()}/edit")->assertOk();
    }
}
