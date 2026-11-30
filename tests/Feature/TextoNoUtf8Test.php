<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Bytes que no son UTF-8 (%FF) en un campo de texto: pasaban 'string' y 'max' y en
 * MySQL (utf8mb4, modo estricto) el INSERT fallaba con «1366 Incorrect string value»,
 * un 500. SQLite los guarda sin quejarse, así que aquí se comprueba que se rechazan
 * con un error de validación y que no se guarda nada.
 */
class TextoNoUtf8Test extends TestCase
{
    use RefreshDatabase;

    private const NO_UTF8 = "Cal\xFFi";

    public function test_nombres_del_catalogo_no_utf8_dan_error_de_validacion()
    {
        $this->actingAs(User::factory()->admin()->create());
        $pais = Pais::factory()->create();
        $depa = Departamento::factory()->create();
        $muni = Municipio::factory()->create();

        $antes = $this->totales();

        $casos = [
            'paises.store' => ['pais_codi' => 'ABC', 'pais_nomb' => self::NO_UTF8],
            'departamentos.store' => ['depa_nomb' => self::NO_UTF8, 'pais_codi' => $pais->pais_codi],
            'municipios.store' => ['muni_nomb' => self::NO_UTF8, 'depa_codi' => $depa->depa_codi],
            'comunas.store' => ['comu_nomb' => self::NO_UTF8, 'muni_codi' => $muni->muni_codi],
        ];

        foreach ($casos as $ruta => $datos) {
            $campo = array_key_first(array_filter($datos, fn ($v) => $v === self::NO_UTF8));

            $this->from(route(str_replace('.store', '.create', $ruta)))
                ->post(route($ruta), $datos)
                ->assertSessionHasErrors($campo);
        }

        $this->assertSame($antes, $this->totales());
    }

    public function test_editar_con_nombre_no_utf8_no_cambia_el_registro()
    {
        $this->actingAs(User::factory()->admin()->create());
        $muni = Municipio::factory()->create(['muni_nomb' => 'Cali']);

        $this->put(route('municipios.update', $muni), [
            'muni_nomb' => self::NO_UTF8,
            'depa_codi' => $muni->depa_codi,
        ])->assertSessionHasErrors('muni_nomb');

        $this->assertSame('Cali', $muni->fresh()->muni_nomb);
    }

    public function test_nombre_de_usuario_no_utf8_en_registro_y_perfil()
    {
        $this->post('/register', [
            'name' => self::NO_UTF8,
            'email' => 'nuevo@example.com',
            'password' => 'secreto-largo',
            'password_confirmation' => 'secreto-largo',
        ])->assertSessionHasErrors('name');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.com']);

        $user = User::factory()->create(['name' => 'Ana']);

        $this->actingAs($user)->patch('/profile', [
            'name' => self::NO_UTF8,
            'email' => $user->email,
        ])->assertSessionHasErrors('name');

        $this->assertSame('Ana', $user->fresh()->name);
    }

    public function test_busqueda_no_utf8_no_redirige_y_sigue_funcionando()
    {
        $this->actingAs(User::factory()->create());
        Municipio::factory()->create(['muni_nomb' => 'Cali']);

        $this->get(route('municipios.index').'?q=%FF')->assertOk();
    }

    public function test_texto_utf8_valido_con_tildes_se_acepta()
    {
        $this->actingAs(User::factory()->admin()->create());
        $depa = Departamento::factory()->create();

        $this->post(route('municipios.store'), [
            'muni_nomb' => 'Bogotá, D.C. — Ñuñoa 🌎',
            'depa_codi' => $depa->depa_codi,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tb_municipio', ['muni_nomb' => 'Bogotá, D.C. — Ñuñoa 🌎']);
    }

    /** @return array<string, int> */
    private function totales(): array
    {
        return array_map(fn ($tabla) => DB::table($tabla)->count(), [
            'tb_pais' => 'tb_pais',
            'tb_departamento' => 'tb_departamento',
            'tb_municipio' => 'tb_municipio',
            'tb_comuna' => 'tb_comuna',
        ]);
    }
}
