<?php

namespace App\Http\Requests\Mascota;

use App\Enums\Especie;
use App\Enums\RolUsuario;
use App\Enums\SexoMascota;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMascotaRequest extends FormRequest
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
        $esAdmin = $this->user()?->esAdmin() ?? false;

        return [
            'tutor_id' => [
                $esAdmin ? 'required' : 'prohibited',
                'integer',
                Rule::exists('users', 'id')->where('rol', RolUsuario::Tutor->value),
            ],
            'nombre' => ['required', 'string', 'max:80'],
            'especie' => ['required', Rule::enum(Especie::class)],
            'raza' => ['nullable', 'string', 'max:80'],
            'sexo' => ['required', Rule::enum(SexoMascota::class)],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'peso_kg' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'esterilizado' => ['sometimes', 'boolean'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
