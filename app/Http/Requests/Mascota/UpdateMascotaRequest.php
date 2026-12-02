<?php

namespace App\Http\Requests\Mascota;

use App\Enums\Especie;
use App\Enums\SexoMascota;
use App\Models\Mascota;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMascotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $mascota = $this->route('mascota');

        return $mascota instanceof Mascota && ($this->user()?->can('update', $mascota) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:80'],
            'especie' => ['sometimes', 'required', Rule::enum(Especie::class)],
            'raza' => ['sometimes', 'nullable', 'string', 'max:80'],
            'sexo' => ['sometimes', 'required', Rule::enum(SexoMascota::class)],
            'fecha_nacimiento' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'peso_kg' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:200'],
            'esterilizado' => ['sometimes', 'boolean'],
            'notas' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
