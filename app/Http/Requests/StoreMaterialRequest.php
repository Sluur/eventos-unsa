<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['nullable', 'string', 'max:150'],
            'archivo' => ['required', 'file', 'mimes:pdf,pptx,zip', 'max:20480'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'archivo' => 'archivo',
        ];
    }

    public function messages(): array
    {
        return [
            'archivo.required' => 'Elegí un archivo.',
            'archivo.mimes' => 'El material tiene que ser PDF, PPTX o ZIP.',
            'archivo.max' => 'El material no puede pesar más de 20 MB.',
            'archivo.uploaded' => 'No se pudo subir el archivo. Probá con uno de menos de 20 MB.',
            'nombre.max' => 'El nombre no puede superar 150 caracteres.',
        ];
    }
}
