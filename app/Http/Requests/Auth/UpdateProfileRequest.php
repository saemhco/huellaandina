<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'telefono' => ['sometimes', 'required', 'regex:/^9\d{8}$/'],
            'dni' => [
                'sometimes',
                'required',
                'digits:8',
                Rule::unique('users', 'dni')->ignore($this->user()?->id),
            ],
        ];
    }
}
