<?php

namespace App\Http\Requests;

use App\Enums\EstadoEstudiante;
use App\Enums\TipoIngreso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EstudianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'dni' => ['required', 'digits:8', Rule::unique('estudiantes', 'dni')->ignore($this->route('estudiante'))],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('estudiante')?->user_id)],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', Password::defaults()],
            'programa_id' => ['required', 'exists:programas,id'],
            'ciclo_actual' => ['required', 'integer', 'between:1,6'],
            'tipo_ingreso' => ['required', Rule::enum(TipoIngreso::class)],
            'anio_ingreso' => ['required', 'integer', 'between:2000,'.(date('Y') + 1)],
            'estado' => ['required', Rule::enum(EstadoEstudiante::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'dni.unique' => 'El DNI ya está registrado.',
        ];
    }

    public function attributes(): array
    {
        return [
            'programa_id' => 'programa',
            'ciclo_actual' => 'ciclo',
            'anio_ingreso' => 'año de ingreso',
            'tipo_ingreso' => 'tipo de ingreso',
            'password' => 'contraseña',
        ];
    }
}
