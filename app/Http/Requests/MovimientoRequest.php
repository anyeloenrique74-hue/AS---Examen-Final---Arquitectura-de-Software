<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Valida el formato de una entrada o salida. El nick y los precios no se aceptan del navegador. */
class MovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', 'string', 'in:Merma,Salidas,Sobrantes'],
            'detalle' => ['nullable', 'string', 'max:60'],
            'documento' => ['nullable', 'string', 'max:16'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'turno' => ['required', 'integer', 'in:0,1,2'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.cuenta' => ['required', 'string', 'max:32'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Elige el tipo de movimiento.',
            'tipo.in' => 'El tipo debe ser Merma, Salidas o Sobrantes.',
            'detalle.max' => 'El detalle admite como máximo 60 caracteres.',
            'documento.max' => 'El documento admite como máximo 16 caracteres.',
            'fecha.required' => 'Indica la fecha.',
            'fecha.date_format' => 'La fecha no es válida.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'turno.required' => 'Elige el turno.',
            'turno.in' => 'El turno debe ser Mañana, Tarde o Noche.',
            'turno.integer' => 'El turno debe ser Mañana, Tarde o Noche.',
            'items.required' => 'Agrega al menos un producto.',
            'items.min' => 'Agrega al menos un producto.',
            'items.max' => 'Un documento admite como máximo 200 productos.',
            'items.*.cuenta.required' => 'Falta la cuenta de un producto.',
            'items.*.cantidad.required' => 'Falta la cantidad de un producto.',
            'items.*.cantidad.numeric' => 'La cantidad debe ser un número.',
            'items.*.cantidad.gt' => 'La cantidad debe ser mayor que 0.',
            'items.*.cantidad.max' => 'La cantidad es demasiado grande.',
            '*.string' => 'El valor enviado no es válido.',
            '*.array' => 'El valor enviado no es válido.',
        ];
    }
}
