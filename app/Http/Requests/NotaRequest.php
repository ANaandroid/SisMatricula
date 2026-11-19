<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'curso_id' => ['required', 'exists:cursos,id'],
            'periodo_id' => ['required', 'exists:periodos,id'],
            'nota' => ['required', 'numeric', 'between:0,20'],
        ];
    }

    public function messages(): array
    {
        return [
            'nota.between' => 'La nota debe estar entre 0 y 20.',
        ];
    }

    public function attributes(): array
    {
        return [
            'curso_id' => 'curso',
            'periodo_id' => 'período',
        ];
    }
}
