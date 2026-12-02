<?php

namespace App\Http\Requests\Cita;

use App\Enums\Sede;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCitaRequest extends FormRequest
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
            'mascota_id' => ['required', 'integer', 'exists:mascotas,id'],
            'fecha_hora' => ['required', 'date', 'after:now'],
            'motivo' => ['required', 'string', 'max:255'],
            'sede' => ['required', Rule::enum(Sede::class)],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
