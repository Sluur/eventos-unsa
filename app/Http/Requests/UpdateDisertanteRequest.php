<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateDisertanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $disertanteId = $this->route('disertante')?->id ?? $this->route('disertante');

        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('disertantes', 'email')->ignore($disertanteId),
            ],
            'biografia' => ['nullable', 'string', 'max:500'],
            'acceso' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (!$this->boolean('acceso') || $validator->errors()->has('email')) {
                    return;
                }

                $usuario = User::where('email', $this->input('email'))->first();
                $otro = $usuario?->disertante;

                if ($otro && $otro->id !== $this->route('disertante')?->id) {
                    $validator->errors()->add('acceso', "Ese email ya es la cuenta de {$otro->nombre} {$otro->apellido}.");
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'apellido' => 'apellido',
            'email' => 'email',
            'biografia' => 'biografía',
            'acceso' => 'acceso al sistema',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'unique' => 'Ya existe un disertante con ese :attribute.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
            'email' => 'El campo :attribute tiene que ser un email válido.',
        ];
    }
}
