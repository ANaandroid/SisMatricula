<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'regex:/^\d{4}-[12]$/', Rule::unique('periodos', 'nombre')->ignore($this->route('periodo'))],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'fecha_inicio_matricula' => ['required', 'date', 'after_or_equal:fecha_inicio', 'before_or_equal:fecha_fin'],
            'fecha_fin_matricula' => ['required', 'date', 'after_or_equal:fecha_inicio_matricula', 'before_or_equal:fecha_fin'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.regex' => 'El nombre debe tener el formato AAAA-1 o AAAA-2 (p. ej. 2026-2).',
            'fecha_inicio_matricula.after_or_equal' => 'Las fechas de matrícula deben estar dentro del período.',
            'fecha_fin_matricula.before_or_equal' => 'Las fechas de matrícula deben estar dentro del período.',
        ];
    }

    public function attributes(): array
    {
        return [
            'fecha_inicio' => 'fecha de inicio',
            'fecha_fin' => 'fecha de fin',
            'fecha_inicio_matricula' => 'inicio de matrícula',
            'fecha_fin_matricula' => 'fin de matrícula',
        ];
    }
}
