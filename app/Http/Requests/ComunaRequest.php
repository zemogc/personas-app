<?php

namespace App\Http\Requests;

use App\Models\Comuna;
use App\Rules\NombreNoRepetidoEnElPadre;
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
            'comu_nomb' => ['required', 'string', 'max:50', new NombreNoRepetidoEnElPadre(
                Comuna::class, 'muni_codi', $this->entero('muni_codi'), $this->route('comuna'),
                'Ya existe una comuna con ese nombre en el municipio seleccionado.',
            )],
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

    /**
     * El padre como entero, o null si no lo es (ese error ya lo da la regla 'integer'):
     * así MySQL no compara '1abc' como 1 al buscar nombres repetidos.
     */
    private function entero(string $campo): ?int
    {
        return filter_var($this->input($campo), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
    }
}
