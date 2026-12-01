<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMatriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cursos_repitencia' => ['nullable', 'array', 'max:10'],
            'cursos_repitencia.*' => ['integer', 'exists:cursos,id'],
        ];
    }

    public function messages(): array
    {
        return [

        ];
    }

    public function attributes(): array
    {
        return [
            'cursos_repitencia' => 'cursos de repitencia',
        ];
    }
}
