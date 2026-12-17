@extends('layouts.app')

@section('titulo', 'Entradas y salidas')

@php
    $hoy = now()->toDateString();
    $hora = now()->hour;
    $turno = $hora < 12 ? 0 : ($hora < 18 ? 1 : 2);
@endphp

@section('contenido')
<div class="pagina">
    <h1 class="pagina__titulo">Entradas y salidas</h1>
    <p class="pagina__ayuda">Registra mermas, salidas y entradas (sobrantes) de uno o varios productos en un solo documento.</p>

    <div id="mov-aviso" class="aviso" role="status" aria-live="polite"></div>

    <form id="mov-formulario" novalidate>
        <fieldset class="panel">
            <legend>Documento</legend>
            <div class="campos campos--3">
                <div class="campo">
                    <label for="mov-documento">Nº de documento</label>
                    <input id="mov-documento" name="documento" maxlength="16" autocomplete="off"
                           aria-describedby="mov-documento-nota">
                    <span class="campo__nota" id="mov-documento-nota">Opcional. Hasta 16 caracteres.</span>
                </div>
                <div class="campo">
                    <label for="mov-fecha">Fecha</label>
                    <input id="mov-fecha" name="fecha" type="date" value="{{ $hoy }}" max="{{ $hoy }}" required>
                </div>
                <div class="campo">
                    <label for="mov-turno">Turno</label>
                    <select id="mov-turno" name="turno">
                        @foreach (['Mañana', 'Tarde', 'Noche'] as $valor => $texto)
                            <option value="{{ $valor }}" @selected($valor === $turno)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="mov-tipo">Tipo de movimiento</label>
                    <select id="mov-tipo" name="tipo">
                        <option value="Merma" data-resta="1">Merma (salida)</option>
                        <option value="Salidas" data-resta="1">Salidas (salida)</option>
                        <option value="Sobrantes" data-resta="0">Sobrantes (entrada)</option>
                    </select>
                </div>
                <div class="campo campo--ancho">
                    <label for="mov-detalle">Detalle</label>
                    <input id="mov-detalle" name="detalle" maxlength="60" autocomplete="off"
                           placeholder="Ejemplo: POR CONTEO EN PRODUCTOS" aria-describedby="mov-detalle-nota">
                    <span class="campo__nota" id="mov-detalle-nota">Opcional. Hasta 60 caracteres.</span>
                </div>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>Agregar producto</legend>
            <div class="campos">
                <div class="campo">
                    <span class="campo__etiqueta" id="mov-producto-etiqueta">Producto</span>
                    <div class="elegido">
                        <p class="campo__valor" id="mov-producto" aria-live="polite" data-vacio>Ningún producto elegido</p>
                        <button type="button" class="boton" id="mov-buscar" aria-describedby="mov-producto-etiqueta mov-producto">Buscar producto</button>
                    </div>
                </div>
                <div class="campos campos--2">
                    <div class="campo">
                        <label for="mov-cantidad">Cantidad</label>
                        <div class="campo__unidad">
                            <input id="mov-cantidad" inputmode="decimal" autocomplete="off" enterkeyhint="done"
                                   aria-describedby="mov-cantidad-error">
                            <span id="mov-unidad" aria-hidden="true"></span>
                        </div>
                        <span class="campo__error" id="mov-cantidad-error"></span>
                    </div>
                    <div class="campo campo--boton">
                        <button type="button" class="boton boton--primario" id="mov-agregar">Agregar a la lista</button>
                    </div>
                </div>
            </div>
        </fieldset>

        <section class="panel" aria-labelledby="mov-lista-titulo">
            <h2 class="panel__titulo" id="mov-lista-titulo">Productos del documento</h2>
            <p class="lista-vacia" id="mov-vacia">Todavía no agregaste productos.</p>
            <table class="tabla" id="mov-tabla" hidden>
                <thead>
                    <tr>
                        <th scope="col">Cuenta</th>
                        <th scope="col">Movimiento</th>
                        <th scope="col" class="numero">Cantidad</th>
                        <th scope="col">Producto</th>
                        <th scope="col" class="numero">Costo</th>
                        <th scope="col" class="numero">Subtotal</th>
                        <th scope="col"><span class="visualmente-oculto">Acción</span></th>
                    </tr>
                </thead>
                <tbody id="mov-items"></tbody>
            </table>

            <p class="total">
                <span>Total en documento</span>
                <output class="total__valor" id="mov-total" aria-live="polite">0.00</output>
            </p>

            <div class="acciones acciones--fin">
                <button type="button" class="boton boton--peligro" id="mov-borrar">Borrar todo</button>
                <button type="submit" class="boton boton--primario" id="mov-registrar">Registrar</button>
            </div>
        </section>
    </form>
</div>

@include('componentes.buscador')
@endsection

@push('scripts')
    <script src="{{ asset('js/movimientos.js') }}?v={{ @filemtime(public_path('js/movimientos.js')) ?: '1' }}"></script>
@endpush
