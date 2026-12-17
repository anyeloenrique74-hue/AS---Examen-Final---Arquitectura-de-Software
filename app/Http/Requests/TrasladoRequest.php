<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Valida el formato de un traslado. El nick y los precios no se aceptan del navegador. */
class TrasladoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cuenta_origen' => ['required', 'string', 'max:32'],
            'cantidad_origen' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'cuenta_destino' => ['required', 'string', 'max:32', 'different:cuenta_origen'],
            'cantidad_destino' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'cuenta_origen.required' => 'Elige el producto de origen.',
            'cuenta_destino.required' => 'Elige el producto de destino.',
            'cuenta_destino.different' => 'El producto de origen y el de destino deben ser distintos.',
            '*.string' => 'El valor enviado no es válido.',
            '*.max' => 'El valor es demasiado grande.',
            'cantidad_origen.required' => 'Indica la cantidad de origen.',
            'cantidad_destino.required' => 'Indica la cantidad de destino.',
            '*.numeric' => 'La cantidad debe ser un número.',
            '*.gt' => 'La cantidad debe ser mayor que 0.',
            'fecha.required' => 'Indica la fecha.',
            'fecha.date_format' => 'La fecha no es válida.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}
