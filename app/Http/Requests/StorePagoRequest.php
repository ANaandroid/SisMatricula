<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'matricula_id' => ['required', 'integer', 'exists:matriculas,id'],
            'n_operacion' => ['required', 'string', 'max:30'],
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'comprobante.mimes' => 'Adjunte un comprobante JPG, PNG o PDF de hasta 2 MB.',
            'comprobante.max' => 'Adjunte un comprobante JPG, PNG o PDF de hasta 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'n_operacion' => 'N.° de operación',
        ];
    }
}
