{{-- Buscador de productos, como "Busca Producto" del sistema anterior. Se abre con Buscador.abrir({...}). --}}
<dialog class="buscador" id="buscador" aria-labelledby="buscador-titulo" aria-describedby="buscador-ayuda">
    <div class="buscador__cabeza">
        <h2 id="buscador-titulo">Buscar producto</h2>
        <button type="button" class="boton boton--suave boton--chico" id="buscador-cerrar">
            <svg class="icono" aria-hidden="true"><use href="#i-cerrar"/></svg>
            Cancelar
        </button>
    </div>

    <form class="buscador__filtros" id="buscador-formulario" role="search" novalidate>
        <div class="campos campos--2">
            <div class="campo">
                <label for="buscador-almacen">Almacén o sucursal</label>
                <select id="buscador-almacen" name="almacen"></select>
            </div>
            <div class="campo">
                <label for="buscador-texto">Nombre o código</label>
                <div class="buscador__texto">
                    <input id="buscador-texto" name="q" type="search" maxlength="100" autocomplete="off"
                           spellcheck="false" enterkeyhint="search" aria-describedby="buscador-ayuda">
                    <button type="submit" class="boton boton--primario" aria-label="Buscar">
                        <svg class="icono" aria-hidden="true"><use href="#i-buscar"/></svg>
                        <span class="buscador__boton-texto">Buscar</span>
                    </button>
                </div>
            </div>
        </div>
        <p class="campo__nota" id="buscador-ayuda">
            Separa las palabras con punto y coma (;). Por ejemplo, <strong>ajinomen;picante</strong> muestra solo los productos que tienen las dos palabras.
        </p>
    </form>

    <div class="buscador__cuerpo">
        <p class="estado" id="buscador-estado" role="status" aria-live="polite"></p>
        <table class="tabla" id="buscador-tabla" hidden>
            <caption class="visualmente-oculto">Productos encontrados</caption>
            <thead>
                <tr>
                    <th scope="col">Descripción</th>
                    <th scope="col">Código</th>
                    <th scope="col" class="numero">Precio</th>
                    <th scope="col">Stock</th>
                    <th scope="col">Unidad</th>
                    <th scope="col"><span class="visualmente-oculto">Acción</span></th>
                </tr>
            </thead>
            <tbody id="buscador-resultados"></tbody>
        </table>
    </div>
</dialog>

@once
    @push('scripts')
        <script src="{{ asset('js/buscador.js') }}?v={{ @filemtime(public_path('js/buscador.js')) ?: '1' }}"></script>
    @endpush
@endonce
