<?php

namespace App\Http\Requests;

use App\Models\User;
use Egulias\EmailValidator\Validation\MessageIDValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['string', 'max:255'],
            // Igual que en el registro: un correo al que Symfony Mime no puede enviar daba un 500.
            'email' => ['email:rfc,'.MessageIDValidation::class, 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
        ];
    }
}
