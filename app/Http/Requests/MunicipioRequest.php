<?php

namespace App\Http\Requests;

use App\Models\Municipio;
use App\Rules\NombreNoRepetidoEnElPadre;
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
        return [
            'muni_nomb' => ['required', 'string', 'max:50', new NombreNoRepetidoEnElPadre(
                Municipio::class, 'depa_codi', $this->entero('depa_codi'), $this->route('municipio'),
                'Ya existe un municipio con ese nombre en el departamento seleccionado.',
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

    /**
     * El padre como entero, o null si no lo es (ese error ya lo da la regla 'integer'):
     * así MySQL no compara '1abc' como 1 al buscar nombres repetidos.
     */
    private function entero(string $campo): ?int
    {
        return filter_var($this->input($campo), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
    }
}
