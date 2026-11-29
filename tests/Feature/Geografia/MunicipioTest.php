<?php

namespace Tests\Feature\Geografia;

use App\Models\Comuna;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;

class MunicipioTest extends CrudConPadreTestCase
{
    protected string $model = Municipio::class;

    protected string $parentModel = Departamento::class;

    protected ?string $childModel = Comuna::class;

    protected string $route = 'municipios';

    protected string $nameColumn = 'muni_nomb';

    protected string $foreignKey = 'depa_codi';

    protected function parentRelation(): string
    {
        return 'departamento';
    }

    protected function parentNameColumn(): string
    {
        return 'depa_nomb';
    }

    public function test_no_elimina_un_municipio_que_es_capital()
    {
        $capital = Municipio::factory()->create();
        Pais::factory()->create(['pais_capi' => $capital->muni_codi]);

        $this->delete(route('municipios.destroy', $capital))->assertSessionHas('error');

        $this->assertDatabaseHas('tb_municipio', ['muni_codi' => $capital->muni_codi]);
    }
}
