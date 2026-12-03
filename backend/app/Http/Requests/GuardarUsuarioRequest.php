<?php

namespace App\Http\Requests;

use App\Http\Controllers\UsuarioController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta o edición de un usuario de oficina. */
class GuardarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('usuario')) {
            $this->merge(['usuario' => mb_strtolower(trim((string) $this->input('usuario')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creando = $this->isMethod('post');
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120'],
            'usuario' => $creando
                ? ['required', 'regex:/^[a-z0-9._-]{3,30}$/', Rule::unique('users', 'usuario')]
                : ['prohibited'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'celular' => ['nullable', 'regex:/^9\d{8}$/'],
            'rol' => ['required', Rule::in(UsuarioController::ROLES_OFICINA)],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'usuario.regex' => 'El usuario va en minúsculas, de 3 a 30 caracteres (letras, números, punto o guion).',
            'usuario.unique' => 'Ese usuario ya existe.',
            'usuario.prohibited' => 'El usuario no se puede cambiar.',
            'email.unique' => 'Ese correo ya lo usa otra cuenta.',
            'celular.regex' => 'El celular debe tener 9 dígitos y empezar con 9.',
        ];
    }
}
