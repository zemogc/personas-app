<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class DepartamentoRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'depa_nomb' => ['required', 'string', 'max:50'],
            'pais_codi' => ['required', 'string', 'exists:tb_pais,pais_codi'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'depa_nomb' => 'nombre',
            'pais_codi' => 'país',
        ];
    }

    /**
     * El código de país se guarda en mayúsculas (ver PaisRequest). En MySQL "col" pasaba
     * exists y la llave foránea (collation _ci) y quedaba en minúsculas: ->with('pais')
     * empareja en PHP, distinguiendo mayúsculas, y el listado daba un 500 con pais null.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('pais_codi'))) {
            $this->merge(['pais_codi' => strtoupper(trim($this->input('pais_codi')))]);
        }
    }
}
