<?php

namespace App\Http\Requests;

use App\Enums\Rol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('usuario'))],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::enum(Rol::class)],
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
            'name' => 'nombre',
            'role' => 'rol',
            'password' => 'contraseña',
        ];
    }
}
