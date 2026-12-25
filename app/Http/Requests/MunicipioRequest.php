<?php

namespace App\Http\Requests;

use App\Models\Municipio;
use App\Rules\NombreNoRepetido;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class MunicipioRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        $departamento = $this->input('depa_codi');

        return [
            // Dos municipios con el mismo nombre en un departamento no se distinguían en el
            // selector de municipio (en departamentos distintos sí se permite: «La Unión»)
            'muni_nomb' => ['required', 'string', 'max:50', new NombreNoRepetido(
                Municipio::query()
                    ->where('depa_codi', is_scalar($departamento) ? $departamento : null)
                    ->when($this->route('municipio'), fn ($q, Municipio $actual) => $q->whereKeyNot($actual->getKey())),
                'muni_nomb',
            )],
            'depa_codi' => ['required', 'integer', 'exists:tb_departamento,depa_codi'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'muni_nomb' => 'nombre',
            'depa_codi' => 'departamento',
        ];
    }
}
