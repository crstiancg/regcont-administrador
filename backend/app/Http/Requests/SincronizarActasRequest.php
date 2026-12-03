<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Lote de actas desde la cola offline. Aquí solo se valida la forma del lote;
 * cada acta se valida por separado en ActaService para que un registro con
 * error no bloquee al resto.
 */
class SincronizarActasRequest extends FormRequest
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
            'actas' => ['required', 'array', 'min:1', 'max:200'],
            'actas.*' => ['array'],
            'actas.*.uuid' => ['required', 'uuid'],
        ];
    }
}
