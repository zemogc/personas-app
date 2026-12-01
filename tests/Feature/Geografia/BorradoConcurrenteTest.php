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
 * El controlador revisa si hay dependientes y luego borra. Si otro administrador crea un hijo
 * entre esos dos pasos, la llave foránea (RESTRICT) rechaza el DELETE y la respuesta era un 500
 * en vez del mensaje de «tiene registros asociados».
 */
class BorradoConcurrenteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, class-string<Model>, class-string<Model>}>
     */
    public static function recursos(): array
    {
        return [
            'país' => ['paises', Pais::class, Departamento::class],
            'departamento' => ['departamentos', Departamento::class, Municipio::class],
            'municipio' => ['municipios', Municipio::class, Comuna::class],
        ];
    }

    #[DataProvider('recursos')]
    public function test_un_hijo_creado_mientras_se_borra_no_da_500(string $ruta, string $modelo, string $hijo)
    {
        $registro = $modelo::factory()->create();

        // Otra petición crea un hijo justo después de la comprobación y antes del DELETE.
        $modelo::deleting(function (Model $padre) use ($hijo) {
            $hijo::factory()->create([$padre->getKeyName() => $padre->getKey()]);
        });

        $this->actingAs(User::factory()->admin()->create())
            ->from(route("{$ruta}.index"))
            ->delete(route("{$ruta}.destroy", $registro))
            ->assertRedirect(route("{$ruta}.index"))
            ->assertSessionHas('error');

        $this->assertModelExists($registro);
    }
}
