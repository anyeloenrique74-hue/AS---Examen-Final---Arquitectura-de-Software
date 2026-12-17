// Pantalla Almacenes: lista los productos de un almacén con su stock.
(() => {
    'use strict';

    const I = window.Inventario;
    const $ = (id) => document.getElementById(id);

    const formulario = $('alm-formulario');
    const selectAlmacen = $('alm-almacen');
    const texto = $('alm-texto');
    const conStock = $('alm-con-stock');
    const estado = $('alm-estado');
    const tabla = $('alm-tabla');
    const cuerpo = $('alm-productos');
    const titulo = $('alm-titulo');
    const LIMITE = 100;

    let listaAlmacenes = [];
    let productos = [];
    let pedidoActual = null;

    function mostrarEstado(mensaje, tipo = '') {
        estado.textContent = mensaje;
        estado.className = tipo === 'cargando' ? 'estado estado--cargando'
            : tipo === 'error' ? 'estado aviso aviso--error' : 'estado';
    }

    function dibujar() {
        cuerpo.replaceChildren();
        const visibles = conStock.checked ? productos.filter((producto) => Number(producto.stock) > 0) : productos;

        visibles.forEach((producto) => {
            const fila = I.crear('tr');
            if (Number(producto.stock) <= 0) fila.classList.add('sin-stock');
            const celda = (tituloCelda, valor, clase = '') => {
                const td = I.crear('td', clase, valor);
                td.dataset.titulo = tituloCelda;
                return td;
            };
            fila.append(
                celda('Cuenta', producto.cuenta, 'corto'),
                celda('Código', producto.codigo, 'corto'),
                celda('Descripción', producto.descripcion),
                celda('Unidad', producto.unidad),
                celda('Costo', I.monto(producto.pc), 'numero'),
                celda('Precio', I.monto(producto.pu), 'numero'),
                celda('Stock', I.cantidad(producto.stock), 'numero'),
            );
            cuerpo.append(fila);
        });

        tabla.hidden = visibles.length === 0;
        titulo.textContent = `Productos de ${I.nombreAlmacen(listaAlmacenes, selectAlmacen.value)}`;

        if (productos.length === 0) {
            mostrarEstado(texto.value.trim() ? 'Ningún producto coincide con el filtro.' : 'Este almacén no tiene productos.');
            return;
        }
        if (visibles.length === 0) {
            mostrarEstado('Ninguno de estos productos tiene stock.');
            return;
        }
        const conExistencias = productos.filter((producto) => Number(producto.stock) > 0).length;
        let resumen = `${visibles.length} ${visibles.length === 1 ? 'producto' : 'productos'}`;
        if (!conStock.checked) resumen += `, ${conExistencias} con stock`;
        resumen += '.';
        if (productos.length >= LIMITE) resumen += ` Se muestran los primeros ${LIMITE}: usa el filtro para encontrar los demás.`;
        mostrarEstado(resumen);
    }

    async function cargarProductos() {
        if (!selectAlmacen.value) return;
        pedidoActual?.abort();
        const control = new AbortController();
        pedidoActual = control;

        mostrarEstado('Cargando productos…', 'cargando');
        tabla.setAttribute('aria-busy', 'true');
        const parametros = new URLSearchParams({ almacen: selectAlmacen.value, q: texto.value.trim() });
        const boton = $('alm-ver');
        boton.disabled = true;
        const respuesta = await I.pedir(`datos/productos?${parametros}`, { senal: control.signal });
        if (respuesta.cancelado || pedidoActual !== control) return;
        boton.disabled = false;
        tabla.removeAttribute('aria-busy');

        if (!respuesta.ok) {
            productos = [];
            cuerpo.replaceChildren();
            tabla.hidden = true;
            mostrarEstado(respuesta.mensaje, 'error');
            return;
        }
        productos = Array.isArray(respuesta.datos) ? respuesta.datos : [];
        dibujar();
    }

    async function iniciar() {
        mostrarEstado('Cargando almacenes…', 'cargando');
        const respuesta = await I.almacenes();
        if (!respuesta.ok) {
            mostrarEstado(respuesta.mensaje, 'error');
            return;
        }
        listaAlmacenes = respuesta.datos;
        if (listaAlmacenes.length === 0) {
            mostrarEstado('No hay almacenes registrados.');
            return;
        }
        // Permite volver a un almacén con un enlace: /almacenes?almacen=20802
        const pedido = new URLSearchParams(location.search).get('almacen') ?? '';
        I.llenarAlmacenes(selectAlmacen, listaAlmacenes, pedido);
        cargarProductos();
    }

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        cargarProductos();
    });
    selectAlmacen.addEventListener('change', () => {
        history.replaceState(null, '', `?almacen=${encodeURIComponent(selectAlmacen.value)}`);
        cargarProductos();
    });
    conStock.addEventListener('change', dibujar);

    iniciar();
})();
