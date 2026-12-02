<?php

namespace App\Http\Requests\Cita;

use App\Enums\EstadoCita;
use App\Enums\Sede;
use App\Models\Cita;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cita = $this->route('cita');

        return $cita instanceof Cita && ($this->user()?->can('update', $cita) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fecha_hora' => ['sometimes', 'required', 'date', 'after:now'],
            'motivo' => ['sometimes', 'required', 'string', 'max:255'],
            'sede' => ['sometimes', 'required', Rule::enum(Sede::class)],
            'notas' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'estado' => ['sometimes', 'required', Rule::enum(EstadoCita::class)],
        ];
    }
}
