<?php

namespace App\Http\Requests\Integraciones;

use Illuminate\Foundation\Http\FormRequest;

class ConsultarAsistenteRequest extends FormRequest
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
            'mascota_id' => ['nullable', 'integer', 'exists:mascotas,id'],
            'sintomas' => ['required', 'string', 'max:2000'],
        ];
    }
}
