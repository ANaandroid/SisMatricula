<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** RF-22: datos de pago que ve el estudiante (Yape/Plin, cuenta bancaria, QR). */
class ConfiguracionPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige el rol de Administrador
    }

    public function rules(): array
    {
        return [
            'yape_numero' => ['nullable', 'regex:/^9\d{8}$/'],
            'yape_titular' => ['nullable', 'string', 'max:100'],
            'banco_nombre' => ['nullable', 'string', 'max:60'],
            'banco_cuenta' => ['nullable', 'string', 'max:30'],
            'banco_cci' => ['nullable', 'digits:20'],
            'banco_titular' => ['nullable', 'string', 'max:100'],
            'pago_instrucciones' => ['nullable', 'string', 'max:500'],
            'pago_qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'quitar_qr' => ['nullable', 'boolean'],
            'monto_ficha_notas' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999'],
            'monto_matricula' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999'],
            'monto_repitencia_por_credito' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return ['yape_numero.regex' => 'El número de Yape/Plin debe tener 9 dígitos y empezar con 9.'];
    }

    public function attributes(): array
    {
        return [
            'yape_numero' => 'número de Yape/Plin', 'banco_cci' => 'CCI', 'pago_qr' => 'imagen del QR',
            'monto_ficha_notas' => 'monto de la ficha de notas', 'monto_matricula' => 'derecho de matrícula',
            'monto_repitencia_por_credito' => 'repitencia por crédito',
        ];
    }
}
