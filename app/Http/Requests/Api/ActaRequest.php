<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** RF-30: acta de notas enviada por el Sistema Académico. */
class ActaRequest extends FormRequest
{
    /** En orden de precedencia: una nota de un acta posterior en la lista no la pisa una anterior (ActaService). */
    public const TIPOS = ['regular', 'recuperacion', 'rectificatoria'];

    public function authorize(): bool
    {
        return true; // la habilidad «actas:enviar» del token se exige en la ruta
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'regex:/^[A-Z0-9][A-Z0-9\-]{5,39}$/'],
            'periodo_id' => ['required', 'integer', 'exists:periodos,id'],
            'curso_id' => ['required', 'integer', 'exists:cursos,id'],
            'tipo' => ['required', 'in:'.implode(',', self::TIPOS)],
            'notas' => ['required', 'array', 'min:1', 'max:300'],
            'notas.*.dni' => ['required', 'string', 'digits:8', 'distinct'],
            'notas.*.nota' => ['required', 'numeric', 'between:0,20'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.regex' => 'El código del acta debe tener de 6 a 40 caracteres: mayúsculas, números y guiones.',
            'notas.*.dni.distinct' => 'El DNI :input aparece más de una vez en el acta.',
        ];
    }
}
