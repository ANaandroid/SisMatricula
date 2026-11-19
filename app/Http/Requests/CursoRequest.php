<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'programa_id' => ['required', 'exists:programas,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'ciclo' => ['required', 'integer', 'between:1,6'],
            'creditos' => ['required', 'integer', 'min:1', 'max:10'],
            'horas' => ['required', 'integer', 'min:1', 'max:20'],
            'estado' => ['boolean'],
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
            'programa_id' => 'programa',
            'creditos' => 'créditos',
        ];
    }
}
