<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class ComunaRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'comu_nomb' => ['required', 'string', 'max:50'],
            'muni_codi' => ['required', 'integer', 'exists:tb_municipio,muni_codi'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'comu_nomb' => 'nombre',
            'muni_codi' => 'municipio',
        ];
    }
}
