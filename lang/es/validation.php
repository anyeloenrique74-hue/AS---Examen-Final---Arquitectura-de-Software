<?php

// Mensajes generales. Cada formulario puede definir los suyos.
return [
    'after_or_equal' => 'El campo :attribute debe ser una fecha desde :date.',
    'array' => 'El campo :attribute debe ser una lista.',
    'before_or_equal' => 'El campo :attribute debe ser una fecha hasta :date.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'date_format' => 'El campo :attribute no es una fecha válida.',
    'decimal' => 'El campo :attribute debe tener :decimal decimales.',
    'different' => 'Los campos :attribute y :other deben ser distintos.',
    'distinct' => 'El campo :attribute está repetido.',
    'gt' => ['numeric' => 'El campo :attribute debe ser mayor que :value.'],
    'gte' => ['numeric' => 'El campo :attribute debe ser como mínimo :value.'],
    'in' => 'El valor de :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'list' => 'El campo :attribute debe ser una lista.',
    'lte' => ['numeric' => 'El campo :attribute debe ser como máximo :value.'],
    'max' => [
        'array' => 'El campo :attribute admite hasta :max elementos.',
        'numeric' => 'El campo :attribute debe ser como máximo :max.',
        'string' => 'El campo :attribute admite hasta :max caracteres.',
    ],
    'min' => [
        'array' => 'El campo :attribute necesita al menos :min elemento(s).',
        'numeric' => 'El campo :attribute debe ser como mínimo :min.',
        'string' => 'El campo :attribute necesita al menos :min caracteres.',
    ],
    'numeric' => 'El campo :attribute debe ser un número.',
    'present' => 'Falta el campo :attribute.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'same' => 'Los campos :attribute y :other deben coincidir.',
    'string' => 'El campo :attribute debe ser un texto.',

    'attributes' => [
        'cantidad_destino' => 'cantidad de destino',
        'cantidad_origen' => 'cantidad de origen',
        'cuenta_destino' => 'producto de destino',
        'cuenta_origen' => 'producto de origen',
        'items' => 'productos',
        'items.*.cantidad' => 'cantidad',
        'items.*.cuenta' => 'producto',
    ],
];
