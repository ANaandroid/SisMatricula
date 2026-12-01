<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** RF-27: cursos de repitencia que se agregan a una matrícula pagada o confirmada. */
class AgregarRepitenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('modificar', $this->route('matricula'));
    }

    public function rules(): array
    {
        return [
            'cursos_repitencia' => ['required', 'array', 'min:1', 'max:10'],
            'cursos_repitencia.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return ['cursos_repitencia.required' => 'Elija al menos un curso de repitencia.'];
    }
}
