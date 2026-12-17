@extends('layouts.app')

@section('titulo', 'Almacenes')

@section('contenido')
<div class="pagina">
    <h1 class="pagina__titulo">Almacenes</h1>
    <p class="pagina__ayuda">Elige un almacén para ver sus productos y su stock actual.</p>

    <form class="panel" id="alm-formulario" role="search" novalidate>
        <div class="campos campos--3">
            <div class="campo">
                <label for="alm-almacen">Almacén</label>
                <select id="alm-almacen" name="almacen">
                    <option value="">Cargando almacenes…</option>
                </select>
            </div>
            <div class="campo">
                <label for="alm-texto">Filtrar productos</label>
                <input id="alm-texto" name="q" type="search" maxlength="100" autocomplete="off" spellcheck="false"
                       enterkeyhint="search" aria-describedby="alm-texto-nota">
                <span class="campo__nota" id="alm-texto-nota">Opcional. Separa las palabras con punto y coma.</span>
            </div>
            <div class="campo">
                <span class="campo__etiqueta campo__espacio" aria-hidden="true">&nbsp;</span>
                <label class="casilla" for="alm-con-stock">
                    <input id="alm-con-stock" type="checkbox">
                    Solo productos con stock
                </label>
            </div>
        </div>
        <div class="acciones">
            <button type="submit" class="boton boton--primario" id="alm-ver">Ver productos</button>
        </div>
    </form>

    <section class="panel" aria-labelledby="alm-titulo">
        <h2 class="panel__titulo" id="alm-titulo">Productos</h2>
        <p class="estado" id="alm-estado" role="status" aria-live="polite"></p>
        <table class="tabla" id="alm-tabla" hidden>
            <thead>
                <tr>
                    <th scope="col">Cuenta</th>
                    <th scope="col">Código</th>
                    <th scope="col">Descripción</th>
                    <th scope="col">Unidad</th>
                    <th scope="col" class="numero">Costo</th>
                    <th scope="col" class="numero">Precio</th>
                    <th scope="col" class="numero">Stock</th>
                </tr>
            </thead>
            <tbody id="alm-productos"></tbody>
        </table>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/almacenes.js') }}?v={{ @filemtime(public_path('js/almacenes.js')) ?: '1' }}"></script>
@endpush
