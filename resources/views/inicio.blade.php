@extends('layouts.app')

@section('titulo', 'Inicio')

@php
    // ruta, título, descripción, ícono
    $opciones = [
        ['/movimientos', 'Entradas y salidas', 'Registra mermas, salidas y sobrantes de varios productos en un documento.', 'movimientos'],
        ['/traslados', 'Traslados', 'Pasa stock de un producto a otro o de un almacén a otro.', 'traslado'],
        ['/almacenes', 'Almacenes', 'Consulta los productos de cada almacén y su stock actual.', 'almacen'],
    ];
    if (session('rol') === 'ADMIN') {
        $opciones[] = ['/reportes/movimientos', 'Reporte de movimientos', 'Revisa los registros guardados entre dos fechas.', 'reporte'];
    }
@endphp

@section('contenido')
<div class="pagina">
    <section class="bienvenida" aria-labelledby="inicio-titulo">
        <h1 id="inicio-titulo">Hola, {{ session('nombre') ?: session('nick') }}</h1>
        <p>¿Qué quieres hacer hoy? Todo lo que registres aquí se guarda en la misma base del sistema de escritorio.</p>
    </section>

    <ul class="accesos">
        @foreach ($opciones as [$ruta, $titulo, $texto, $icono])
            <li>
                <a href="{{ url($ruta) }}">
                    <span class="accesos__icono" aria-hidden="true"><svg class="icono"><use href="#i-{{ $icono }}"/></svg></span>
                    <span>
                        <strong>{{ $titulo }}</strong>
                        <span class="accesos__texto">{{ $texto }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
@endsection
