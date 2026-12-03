<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Coordinador de local o personero de mesa: se busca/crea la persona por DNI. */
class AsignarPersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dni' => ['required', 'digits:8'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'celular' => ['nullable', 'regex:/^9\d{8}$/'],
            'tipo' => ['sometimes', 'in:titular,alterno'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'celular.regex' => 'El celular debe tener 9 dígitos y empezar con 9.',
        ];
    }
}
