@extends('layouts.app')

@section('titulo', 'Entradas y salidas')

@php
    $hoy = now()->toDateString();
    $hora = now()->hour;
    $turno = $hora < 12 ? 0 : ($hora < 18 ? 1 : 2);
@endphp

@section('contenido')
<div class="pagina">
    <div class="pagina__cabeza">
        <span class="pagina__icono" aria-hidden="true"><svg class="icono"><use href="#i-movimientos"/></svg></span>
        <div>
            <h1 class="pagina__titulo">Entradas y salidas</h1>
            <p class="pagina__ayuda">Registra mermas, salidas y sobrantes de uno o varios productos en un solo documento.</p>
        </div>
    </div>

    <div id="mov-aviso" class="aviso" role="status" aria-live="polite"></div>

    <form id="mov-formulario" novalidate>
        <div class="rejilla rejilla--2">
            <fieldset class="tarjeta">
                <legend class="tarjeta__titulo"><span class="paso" aria-hidden="true">1</span> Datos del documento</legend>
                <div class="campos campos--2">
                    <div class="campo">
                        <label for="mov-tipo">Tipo de movimiento</label>
                        <select id="mov-tipo" name="tipo" aria-describedby="mov-tipo-nota mov-tipo-error">
                            <option value="Merma" data-resta="1" data-ayuda="Pérdida o daño. Resta del stock.">Merma</option>
                            <option value="Salidas" data-resta="1" data-ayuda="Salida de mercadería. Resta del stock.">Salidas</option>
                            <option value="Sobrantes" data-resta="0" data-ayuda="Entrada por sobrante. Suma al stock.">Sobrantes (entrada)</option>
                        </select>
                        <span class="campo__nota" id="mov-tipo-nota"></span>
                        <span class="campo__error" id="mov-tipo-error"></span>
                    </div>
                    <div class="campo">
                        <label for="mov-documento">Nº de documento <span class="campo__opcional">(opcional)</span></label>
                        <input id="mov-documento" name="documento" maxlength="16" autocomplete="off"
                               aria-describedby="mov-documento-error">
                        <span class="campo__error" id="mov-documento-error"></span>
                    </div>
                    <div class="campo">
                        <label for="mov-fecha">Fecha</label>
                        <input id="mov-fecha" name="fecha" type="date" value="{{ $hoy }}" max="{{ $hoy }}" required
                               aria-describedby="mov-fecha-error">
                        <span class="campo__error" id="mov-fecha-error"></span>
                    </div>
                    <div class="campo">
                        <label for="mov-turno">Turno</label>
                        <select id="mov-turno" name="turno" aria-describedby="mov-turno-error">
                            @foreach (['Mañana', 'Tarde', 'Noche'] as $valor => $texto)
                                <option value="{{ $valor }}" @selected($valor === $turno)>{{ $texto }}</option>
                            @endforeach
                        </select>
                        <span class="campo__error" id="mov-turno-error"></span>
                    </div>
                    <div class="campo campo--ancho">
                        <label for="mov-detalle">Detalle <span class="campo__opcional">(opcional, hasta 60 letras)</span></label>
                        <input id="mov-detalle" name="detalle" maxlength="60" autocomplete="off"
                               placeholder="Ejemplo: POR CONTEO EN PRODUCTOS" aria-describedby="mov-detalle-error">
                        <span class="campo__error" id="mov-detalle-error"></span>
                    </div>
                </div>
            </fieldset>

            <fieldset class="tarjeta">
                <legend class="tarjeta__titulo"><span class="paso" aria-hidden="true">2</span> Agregar producto</legend>
                <div class="campos">
                    <div class="campo">
                        <span class="campo__etiqueta" id="mov-producto-etiqueta">Producto</span>
                        <div class="elegido">
                            <div class="campo__valor" id="mov-producto" aria-live="polite" data-vacio>Ningún producto elegido</div>
                            <button type="button" class="boton" id="mov-buscar" aria-describedby="mov-producto-etiqueta mov-producto">
                                <svg class="icono" aria-hidden="true"><use href="#i-buscar"/></svg>
                                Buscar producto
                            </button>
                        </div>
                    </div>
                    <div class="campos campos--2">
                        <div class="campo">
                            <label for="mov-cantidad">Cantidad</label>
                            <div class="campo__unidad">
                                <input id="mov-cantidad" inputmode="decimal" autocomplete="off" enterkeyhint="done"
                                       aria-describedby="mov-cantidad-error mov-cantidad-advertencia mov-cantidad-nota">
                                <span id="mov-unidad" aria-hidden="true"></span>
                            </div>
                            <span class="campo__error" id="mov-cantidad-error"></span>
                            <span class="campo__advertencia" id="mov-cantidad-advertencia"></span>
                            <span class="campo__nota" id="mov-cantidad-nota">Pulsa Enter para agregar más rápido.</span>
                        </div>
                        <div class="campo campo--boton">
                            <button type="button" class="boton" id="mov-agregar">
                                <svg class="icono" aria-hidden="true"><use href="#i-mas"/></svg>
                                Agregar a la lista
                            </button>
                        </div>
                    </div>
                </div>
            </fieldset>
        </div>

        <section class="tarjeta" aria-labelledby="mov-lista-titulo">
            <h2 class="tarjeta__titulo" id="mov-lista-titulo"><span class="paso" aria-hidden="true">3</span> Productos del documento</h2>
            <p class="lista-vacia" id="mov-vacia">
                <svg class="icono" aria-hidden="true"><use href="#i-lista"/></svg>
                Todavía no agregaste productos. Búscalos en el paso 2.
            </p>
            <table class="tabla" id="mov-tabla" hidden>
                <thead>
                    <tr>
                        <th scope="col">Producto</th>
                        <th scope="col">Movimiento</th>
                        <th scope="col" class="numero">Cantidad</th>
                        <th scope="col" class="numero">Costo</th>
                        <th scope="col" class="numero">Subtotal</th>
                        <th scope="col"><span class="visualmente-oculto">Acción</span></th>
                    </tr>
                </thead>
                <tbody id="mov-items"></tbody>
            </table>
        </section>

        <div class="barra-accion">
            <p class="total">
                <span class="total__etiqueta" id="mov-total-etiqueta">Total en documento</span>
                <output class="total__valor" id="mov-total" aria-labelledby="mov-total-etiqueta" aria-live="polite">0.00</output>
                <span class="total__detalle" id="mov-conteo">Sin productos</span>
            </p>
            <div class="barra-accion__botones">
                <button type="button" class="boton boton--peligro" id="mov-borrar">
                    <svg class="icono" aria-hidden="true"><use href="#i-basura"/></svg>
                    Borrar todo
                </button>
                <button type="submit" class="boton boton--primario" id="mov-registrar">
                    <svg class="icono" aria-hidden="true"><use href="#i-check"/></svg>
                    Registrar
                </button>
            </div>
        </div>
    </form>
</div>

@include('componentes.buscador')
@endsection

@push('scripts')
    <script src="{{ asset('js/movimientos.js') }}?v={{ @filemtime(public_path('js/movimientos.js')) ?: '1' }}"></script>
@endpush
