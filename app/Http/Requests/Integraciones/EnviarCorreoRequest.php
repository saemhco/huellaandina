<?php

namespace App\Http\Requests\Integraciones;

use Illuminate\Foundation\Http\FormRequest;

class EnviarCorreoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'destinatario' => ['required', 'email', 'max:150'],
            'asunto' => ['required', 'string', 'max:150'],
            'cuerpo' => ['required', 'string', 'max:5000'],
        ];
    }
}
