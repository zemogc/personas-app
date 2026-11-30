<?php

namespace Tests\Feature\Geografia;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * El listado filtra con la query string, pero las vistas leían request('q'), que en una
 * petición con cuerpo JSON toma el valor del cuerpo: un arreglo daba «Array to string
 * conversion» (500) y un texto se mostraba como búsqueda aunque no se hubiera aplicado.
 */
class BusquedaConCuerpoJsonTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function listados(): array
    {
        return [
            'países' => ['paises'],
            'departamentos' => ['departamentos'],
            'municipios' => ['municipios'],
            'comunas' => ['comunas'],
        ];
    }

    #[DataProvider('listados')]
    public function test_un_arreglo_en_el_cuerpo_json_no_da_500(string $ruta)
    {
        $this->actingAs(User::factory()->create());

        $this->call('GET', route("{$ruta}.index", ['q' => 'zzz']), server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['q' => ['a']]))
            ->assertOk()
            ->assertSee('No hay resultados para «zzz».', false)
            ->assertSee('value="zzz"', false);
    }

    #[DataProvider('listados')]
    public function test_un_texto_en_el_cuerpo_json_no_se_muestra_como_busqueda(string $ruta)
    {
        $this->actingAs(User::factory()->create());

        $this->call('GET', route("{$ruta}.index"), server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['q' => 'fantasma']))
            ->assertOk()
            ->assertSee('No hay registros.')
            ->assertDontSee('fantasma');
    }
}
