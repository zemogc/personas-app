<?php

namespace App\Http\Requests;

use App\Models\Departamento;
use App\Models\Pais;
use Closure;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule as Regla;

class PaisRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        $codigo = $this->route('pais')?->pais_codi ?? $this->input('pais_codi');

        $rules = [
            'pais_nomb' => ['required', 'string', 'max:50', $this->nombreNoRepetido()],
            // La capital tiene que ser un municipio del propio país (un país nuevo aún no tiene).
            'pais_capi' => ['nullable', 'integer', Regla::exists('tb_municipio', 'muni_codi')->whereIn(
                'depa_codi',
                is_string($codigo) ? Departamento::where('pais_codi', $codigo)->pluck('depa_codi')->all() : [],
            )],
        ];

        // El código es la llave primaria: solo se define al crear.
        if ($this->isMethod('post')) {
            $rules['pais_codi'] = ['required', 'alpha:ascii', 'size:3', 'unique:tb_pais,pais_codi'];
        }

        return $rules;
    }

    /**
     * El nombre no se repite aunque cambien mayúsculas o espacios: dos «Colombia» eran
     * indistinguibles en el selector de país. Se compara en PHP para que SQLite y MySQL
     * (collation _ci) se comporten igual.
     */
    private function nombreNoRepetido(): Closure
    {
        $normalizar = fn (string $nombre) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($nombre)));

        return function (string $attribute, mixed $value, Closure $fail) use ($normalizar) {
            if (! is_string($value)) {
                return;
            }

            $repetido = Pais::query()
                ->when($this->route('pais'), fn ($q, Pais $pais) => $q->whereKeyNot($pais->getKey()))
                ->pluck('pais_nomb')
                ->contains(fn ($nombre) => $normalizar($nombre) === $normalizar($value));

            if ($repetido) {
                $fail('validation.unique')->translate();
            }
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pais_capi.exists' => 'El municipio capital debe ser un municipio de este país.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pais_codi' => 'código',
            'pais_nomb' => 'nombre',
            'pais_capi' => 'municipio capital',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Solo texto: un arreglo (pais_codi[]=x) hacía fallar strtoupper con un 500;
        // así llega a la regla 'alpha' y responde un error de validación.
        if (is_string($this->input('pais_codi'))) {
            $this->merge(['pais_codi' => strtoupper(trim($this->input('pais_codi')))]);
        }
    }
}
