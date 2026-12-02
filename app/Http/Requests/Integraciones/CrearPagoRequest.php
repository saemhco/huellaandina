<?php

namespace App\Http\Requests\Integraciones;

use Illuminate\Foundation\Http\FormRequest;

class CrearPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cita_id' => ['required', 'integer', 'exists:citas,id'],
            'monto' => ['required', 'numeric', 'min:1', 'max:99999'],
            'descripcion' => ['required', 'string', 'max:255'],
            'token_culqi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
