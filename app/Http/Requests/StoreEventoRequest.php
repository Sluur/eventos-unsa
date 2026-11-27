<?php

namespace App\Http\Requests;

use App\Models\Disertante;
use App\Models\Evento;
use App\Models\Lugar;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:200'],
            'descripcion' => ['required', 'string'],
            'fecha_inicio' => ['required', 'date', 'after:now'],
            'duracion_minutos' => ['required', 'integer', Rule::in(Evento::DURACIONES)],
            'inscripcion_hasta' => ['nullable', 'date', 'before:fecha_inicio'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'lugar_id' => ['required', 'integer', 'exists:lugares,id'],
            'cupo' => ['required', 'integer', 'min:1'],
            'solo_registrados' => ['boolean'],
            'estado' => ['required', 'in:borrador,publicado'],
            'disertantes' => ['required', 'array', 'min:1'],
            'disertantes.*' => ['integer', Rule::exists('disertantes', 'id')->where('activo', true)],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'resolucion_numero' => ['nullable', 'string', 'max:100'],
            'resolucion' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['lugar_id', 'cupo'])) {
                    return;
                }

                $lugar = Lugar::find($this->input('lugar_id'));

                if ($lugar && (int) $this->input('cupo') > $lugar->capacidad) {
                    $validator->errors()->add(
                        'cupo',
                        "El cupo no puede superar la capacidad del lugar ({$lugar->capacidad})."
                    );
                }
            },
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['fecha_inicio', 'duracion_minutos'])) {
                    return;
                }

                $inicio = Carbon::parse($this->input('fecha_inicio'));
                $fin = $inicio->copy()->addMinutes((int) $this->input('duracion_minutos'));
                $solapados = fn () => Evento::solapadosCon($inicio, $fin, $this->route('evento')?->id);

                if (!$validator->errors()->has('lugar_id')) {
                    $ocupado = $solapados()->where('lugar_id', $this->input('lugar_id'))->with('lugar')->first();

                    if ($ocupado) {
                        $validator->errors()->add(
                            'lugar_id',
                            "El {$ocupado->lugar->nombre} ya está ocupado por «{$ocupado->titulo}» de {$ocupado->horario()}."
                        );
                    }
                }

                foreach (Disertante::whereIn('id', (array) $this->input('disertantes', []))->get() as $disertante) {
                    $otro = $solapados()
                        ->whereHas('disertantes', fn ($q) => $q->whereKey($disertante->id))
                        ->first();

                    if ($otro) {
                        $validator->errors()->add(
                            'disertantes',
                            "{$disertante->nombre} {$disertante->apellido} ya da «{$otro->titulo}» en ese horario."
                        );
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'titulo' => 'título',
            'descripcion' => 'descripción',
            'fecha_inicio' => 'fecha de inicio',
            'duracion_minutos' => 'duración',
            'inscripcion_hasta' => 'fecha límite de inscripción',
            'categoria_id' => 'categoría',
            'lugar_id' => 'lugar',
            'cupo' => 'cupo',
            'solo_registrados' => 'solo usuarios registrados',
            'estado' => 'estado',
            'disertantes' => 'disertantes',
            'disertantes.*' => 'disertante',
            'imagen' => 'imagen',
            'resolucion_numero' => 'número de resolución',
            'resolucion' => 'resolución',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
            'date' => 'El campo :attribute no es una fecha válida.',
            'fecha_inicio.after' => 'La fecha de inicio tiene que ser futura.',
            'duracion_minutos.in' => 'Elegí una duración de la lista.',
            'inscripcion_hasta.before' => 'La fecha límite de inscripción tiene que ser anterior al inicio del evento.',
            'integer' => 'El campo :attribute tiene que ser un número entero.',
            'min' => 'El campo :attribute tiene que ser al menos :min.',
            'exists' => 'El :attribute seleccionado no existe.',
            'categoria_id.exists' => 'La categoría seleccionada no existe.',
            'disertantes.*.exists' => 'El disertante elegido no existe o está inactivo.',
            'disertantes.required' => 'Elegí al menos un disertante.',
            'disertantes.min' => 'Elegí al menos un disertante.',
            'categoria_id.required' => 'Elegí una categoría.',
            'in' => 'El :attribute no es válido.',
            'array' => 'El campo :attribute no es válido.',
            'imagen.image' => 'El archivo tiene que ser una imagen.',
            'imagen.mimes' => 'La imagen tiene que ser JPG, PNG o WEBP.',
            'imagen.max' => 'La imagen no puede pesar más de 2 MB.',
            'imagen.uploaded' => 'No se pudo subir la imagen. Probá con una de menos de 2 MB.',
            'resolucion.mimes' => 'La resolución tiene que ser un PDF.',
            'resolucion.max' => 'La resolución no puede pesar más de 10 MB.',
            'resolucion.uploaded' => 'No se pudo subir la resolución. Probá con un PDF de menos de 10 MB.',
        ];
    }
}
