@extends('layouts.app')

@section('titulo', 'Traslados')

@php($hoy = now()->toDateString())

@section('contenido')
<div class="pagina">
    <h1 class="pagina__titulo">Traslados</h1>
    <p class="pagina__ayuda">Mueve stock de un producto a otro, en el mismo almacén o entre almacenes. Se resta en el origen y se suma en el destino.</p>

    <div id="tra-aviso" class="aviso" role="status" aria-live="polite"></div>

    <form id="tra-formulario" novalidate>
        <div class="campos campos--2">
            @foreach (['origen' => 'Origen', 'destino' => 'Destino'] as $lado => $titulo)
                <fieldset class="panel">
                    <legend>{{ $titulo }}</legend>
                    <div class="campos">
                        <div class="campo">
                            <label for="tra-almacen-{{ $lado }}">Almacén de {{ $lado }}</label>
                            <select id="tra-almacen-{{ $lado }}" data-lado="{{ $lado }}">
                                <option value="">Cargando almacenes…</option>
                            </select>
                        </div>
                        <div class="campo">
                            <span class="campo__etiqueta" id="tra-producto-{{ $lado }}-etiqueta">Producto de {{ $lado }}</span>
                            <div class="elegido">
                                <p class="campo__valor" id="tra-producto-{{ $lado }}" aria-live="polite" data-vacio>Ningún producto elegido</p>
                                <button type="button" class="boton" id="tra-buscar-{{ $lado }}" data-lado="{{ $lado }}"
                                        aria-describedby="tra-producto-{{ $lado }}-etiqueta tra-producto-{{ $lado }}">Buscar producto</button>
                            </div>
                        </div>
                        <div class="campo">
                            <label for="tra-cantidad-{{ $lado }}">Cantidad de {{ $lado }}</label>
                            <div class="campo__unidad">
                                <input id="tra-cantidad-{{ $lado }}" name="cantidad_{{ $lado }}" inputmode="decimal" autocomplete="off"
                                       @if ($lado === 'destino') readonly aria-describedby="tra-cantidad-destino-nota"
                                       @else aria-describedby="tra-cantidad-origen-error tra-cantidad-origen-nota" @endif>
                                <span id="tra-unidad-{{ $lado }}" aria-hidden="true"></span>
                            </div>
                            @if ($lado === 'origen')
                                <span class="campo__error" id="tra-cantidad-origen-error"></span>
                                <span class="campo__nota" id="tra-cantidad-origen-nota"></span>
                            @else
                                <span class="campo__nota" id="tra-cantidad-destino-nota">Es igual a la cantidad de origen.</span>
                            @endif
                        </div>
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="panel">
            <div class="campos campos--2">
                <div class="campo">
                    <label for="tra-fecha">Fecha</label>
                    <input id="tra-fecha" name="fecha" type="date" value="{{ $hoy }}" max="{{ $hoy }}" required>
                </div>
            </div>
            <div class="acciones acciones--fin">
                <button type="button" class="boton boton--peligro" id="tra-limpiar">Limpiar</button>
                <button type="submit" class="boton boton--primario" id="tra-trasladar">Trasladar</button>
            </div>
        </div>
    </form>
</div>

@include('componentes.buscador')
@endsection

@push('scripts')
    <script src="{{ asset('js/traslados.js') }}?v={{ @filemtime(public_path('js/traslados.js')) ?: '1' }}"></script>
@endpush
