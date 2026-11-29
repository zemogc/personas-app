<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class PaisRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        $rules = [
            'pais_nomb' => ['required', 'string', 'max:50'],
            'pais_capi' => ['nullable', 'integer', 'exists:tb_municipio,muni_codi'],
        ];

        // El código es la llave primaria: solo se define al crear.
        if ($this->isMethod('post')) {
            $rules['pais_codi'] = ['required', 'alpha:ascii', 'size:3', 'unique:tb_pais,pais_codi'];
        }

        return $rules;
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
