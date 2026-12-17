@extends('layouts.app')

@section('titulo', 'Inicio')

@php
    $opciones = [
        ['/movimientos', 'Entradas y salidas', 'Registra mermas, salidas y sobrantes de varios productos en un documento.'],
        ['/traslados', 'Traslados', 'Pasa stock de un producto a otro o de un almacén a otro.'],
        ['/almacenes', 'Almacenes', 'Consulta los productos de cada almacén y su stock actual.'],
    ];
    if (session('rol') === 'ADMIN') {
        $opciones[] = ['/reportes/movimientos', 'Reporte de movimientos', 'Revisa los registros guardados entre dos fechas.'];
    }
@endphp

@section('contenido')
<div class="pagina">
    <h1 class="pagina__titulo">Hola, {{ session('nombre') ?: session('nick') }}</h1>
    <p class="pagina__ayuda">¿Qué quieres hacer hoy? Todo lo que registres aquí se guarda en la misma base del sistema de escritorio.</p>

    <ul class="accesos">
        @foreach ($opciones as [$ruta, $titulo, $texto])
            <li>
                <a href="{{ url($ruta) }}">
                    <strong>{{ $titulo }}</strong>
                    <span>{{ $texto }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
@endsection
