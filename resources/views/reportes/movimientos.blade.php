@extends('layouts.app')

@section('titulo', 'Reporte de movimientos')

@php
    $fecha = fn ($valor) => $valor ? \Illuminate\Support\Carbon::parse($valor)->format('d/m/Y') : '';
    // Cantidad sin ceros sobrantes: 4, 1.5. Las filas de diferencia no tienen cantidad.
    $cantidad = fn ($valor) => $valor === null ? '—' : rtrim(rtrim(number_format((float) $valor, 6, '.', ''), '0'), '.');
@endphp

@section('contenido')
<style>
    .reporte { box-sizing: border-box; width: 100%; max-width: 75rem; margin: 0 auto; padding: 1rem; color: #1d2430; }
    .reporte *, .reporte *::before { box-sizing: border-box; }
    .reporte h1 { margin: 0 0 1rem; font-size: 1.5rem; line-height: 1.2; }
    .reporte__filtro { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; margin-bottom: 1rem; }
    .reporte__filtro > div { flex: 1 1 9rem; max-width: 14rem; }
    .reporte label { display: block; margin-bottom: .3rem; font-weight: 600; }
    .reporte input { width: 100%; min-height: 44px; padding: .5rem .65rem; border: 1px solid #7b8790; border-radius: 6px; background: #fff; color: inherit; font: inherit; font-size: 1rem; }
    .reporte button { min-height: 44px; padding: 0 1.25rem; border: 0; border-radius: 6px; background: #1f6f54; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
    .reporte button:hover { background: #185842; }
    .reporte input:focus-visible, .reporte button:focus-visible { outline: 3px solid #6bb89b; outline-offset: 2px; }
    .reporte__error { padding: .75rem; border: 1px solid #b3261e; border-radius: 6px; background: #fdf0ef; color: #8c1d18; }
    .reporte__resumen { margin: 0 0 .75rem; color: #4a5560; }
    .reporte table { width: 100%; border-collapse: collapse; font-size: .95rem; }
    .reporte th, .reporte td { padding: .55rem .6rem; border-bottom: 1px solid #d5dcd8; text-align: left; vertical-align: top; overflow-wrap: break-word; }
    .reporte th { background: #e6efeb; white-space: nowrap; }
    .reporte .numero { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .reporte .corto { white-space: nowrap; }
    @media (max-width: 800px) {
        .reporte thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
        .reporte table, .reporte tbody, .reporte tr, .reporte td { display: block; }
        .reporte tr { margin-bottom: .75rem; padding: .35rem .75rem; border: 1px solid #d5dcd8; border-radius: 6px; }
        .reporte td, .reporte .numero { display: grid; grid-template-columns: 6.5rem 1fr; gap: .5rem; padding: .35rem 0; border: 0; text-align: left; white-space: normal; }
        .reporte td::before { content: attr(data-titulo); color: #4a5560; font-weight: 600; }
    }
</style>

<section class="reporte">
    <h1>Reporte de movimientos</h1>

    <form class="reporte__filtro" method="get" action="{{ url('/reportes/movimientos') }}">
        <div>
            <label for="desde">Desde</label>
            <input id="desde" name="desde" type="date" value="{{ $desde }}" required>
        </div>
        <div>
            <label for="hasta">Hasta</label>
            <input id="hasta" name="hasta" type="date" value="{{ $hasta }}" required>
        </div>
        <button type="submit">Ver reporte</button>
    </form>

    @if ($errors->any())
        <p class="reporte__error" role="alert">{{ $errors->first() }}</p>
    @elseif ($filas === [])
        <p>No hay movimientos entre el {{ $fecha($desde) }} y el {{ $fecha($hasta) }}.</p>
    @else
        <p class="reporte__resumen">
            @if (count($filas) >= $limite)
                Se muestran los {{ $limite }} registros más recientes. Elige un rango de fechas menor para ver el resto.
            @else
                {{ count($filas) }} {{ count($filas) === 1 ? 'registro' : 'registros' }} entre el {{ $fecha($desde) }} y el {{ $fecha($hasta) }}.
            @endif
        </p>
        <table>
            <thead>
                <tr>
                    <th scope="col">Registro</th>
                    <th scope="col">Documento</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Detalle</th>
                    <th scope="col">Cuenta</th>
                    <th scope="col" class="numero">Cantidad</th>
                    <th scope="col" class="numero">Monto</th>
                    <th scope="col">Usuario</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($filas as $fila)
                    <tr>
                        <td data-titulo="Registro" class="corto">{{ $fila['NOREG'] }}</td>
                        <td data-titulo="Documento" class="corto">{{ $fila['DUAL'] }}</td>
                        <td data-titulo="Fecha" class="corto">{{ $fecha($fila['FECHA']) }}</td>
                        <td data-titulo="Detalle">{{ $fila['DETALLE'] }}</td>
                        <td data-titulo="Cuenta" class="corto">{{ $fila['ULINK'] }}</td>
                        <td data-titulo="Cantidad" class="numero">{{ $cantidad($fila['CANTIDAD']) }}</td>
                        <td data-titulo="Monto" class="numero">{{ number_format((float) $fila['MONTO'], 2) }}</td>
                        <td data-titulo="Usuario">{{ $fila['NICK'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
@endsection
