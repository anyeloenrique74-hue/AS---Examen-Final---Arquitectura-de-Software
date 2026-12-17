@extends('layouts.app')

@section('titulo', 'Traslados')

@php
    $hoy = now()->toDateString();
    $lados = [
        'origen' => ['Origen', 'Sale de aquí', '1'],
        'destino' => ['Destino', 'Entra aquí', '2'],
    ];
@endphp

@section('contenido')
<div class="pagina">
    <div class="pagina__cabeza">
        <span class="pagina__icono" aria-hidden="true"><svg class="icono"><use href="#i-traslado"/></svg></span>
        <div>
            <h1 class="pagina__titulo">Traslados</h1>
            <p class="pagina__ayuda">Pasa stock de un producto a otro, en el mismo almacén o entre almacenes.</p>
        </div>
    </div>

    <div id="tra-aviso" class="aviso" role="status" aria-live="polite"></div>

    <form id="tra-formulario" novalidate>
        <div class="flujo">
            @foreach ($lados as $lado => [$titulo, $explicacion, $paso])
                <fieldset class="tarjeta tarjeta--{{ $lado }}">
                    <legend class="tarjeta__titulo">
                        <span class="paso" aria-hidden="true">{{ $paso }}</span>
                        {{ $titulo }} <span class="lado__etiqueta">· {{ $explicacion }}</span>
                    </legend>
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
                                <div class="campo__valor" id="tra-producto-{{ $lado }}" aria-live="polite" data-vacio>Ningún producto elegido</div>
                                <button type="button" class="boton" id="tra-buscar-{{ $lado }}" data-lado="{{ $lado }}"
                                        aria-describedby="tra-producto-{{ $lado }}-etiqueta tra-producto-{{ $lado }} tra-buscar-{{ $lado }}-error">
                                    <svg class="icono" aria-hidden="true"><use href="#i-buscar"/></svg>
                                    Buscar producto
                                </button>
                            </div>
                            <span class="campo__error" id="tra-buscar-{{ $lado }}-error"></span>
                        </div>
                        <div class="campo">
                            <label for="tra-cantidad-{{ $lado }}">Cantidad de {{ $lado }}</label>
                            <div class="campo__unidad">
                                <input id="tra-cantidad-{{ $lado }}" name="cantidad_{{ $lado }}" inputmode="decimal" autocomplete="off"
                                       @if ($lado === 'destino') readonly aria-describedby="tra-cantidad-destino-nota tra-cantidad-destino-error"
                                       @else aria-describedby="tra-cantidad-origen-error tra-cantidad-origen-nota" @endif>
                                <span id="tra-unidad-{{ $lado }}" aria-hidden="true"></span>
                            </div>
                            <span class="campo__error" id="tra-cantidad-{{ $lado }}-error"></span>
                            @if ($lado === 'origen')
                                <span class="campo__nota" id="tra-cantidad-origen-nota"></span>
                            @else
                                <span class="campo__nota" id="tra-cantidad-destino-nota">Se copia de la cantidad de origen.</span>
                            @endif
                        </div>
                    </div>
                </fieldset>

                @if ($loop->first)
                    <div class="flujo__flecha" aria-hidden="true"><svg class="icono"><use href="#i-traslado"/></svg></div>
                @endif
            @endforeach
        </div>

        <fieldset class="tarjeta">
            <legend class="tarjeta__titulo"><span class="paso" aria-hidden="true">3</span> Fecha y confirmación</legend>
            <div class="campos campos--2">
                <div class="campo">
                    <label for="tra-fecha">Fecha</label>
                    <input id="tra-fecha" name="fecha" type="date" value="{{ $hoy }}" max="{{ $hoy }}" required
                           aria-describedby="tra-fecha-error">
                    <span class="campo__error" id="tra-fecha-error"></span>
                </div>
            </div>
            <p class="resumen" id="tra-resumen" aria-live="polite" hidden></p>
        </fieldset>

        <div class="barra-accion">
            <div class="barra-accion__botones">
                <button type="button" class="boton boton--peligro" id="tra-limpiar">
                    <svg class="icono" aria-hidden="true"><use href="#i-limpiar"/></svg>
                    Limpiar
                </button>
                <button type="submit" class="boton boton--primario" id="tra-trasladar">
                    <svg class="icono" aria-hidden="true"><use href="#i-traslado"/></svg>
                    Trasladar
                </button>
            </div>
        </div>
    </form>
</div>

@include('componentes.buscador')
@endsection

@push('scripts')
    <script src="{{ asset('js/traslados.js') }}?v={{ @filemtime(public_path('js/traslados.js')) ?: '1' }}"></script>
@endpush
