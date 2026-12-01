<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150', Rule::unique('programas', 'nombre')->ignore($this->route('programa'))],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'duracion_ciclos' => ['required', 'integer', 'in:6'],
            'estado' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'duracion_ciclos.in' => 'Cada programa tiene 6 ciclos (RB-08).',
        ];
    }

    public function attributes(): array
    {
        return [
            'duracion_ciclos' => 'duración en ciclos',
        ];
    }
}
