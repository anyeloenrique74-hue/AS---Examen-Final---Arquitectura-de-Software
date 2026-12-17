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
    const estadisticas = $('alm-estadisticas');
    const LIMITE = 100;

    let listaAlmacenes = [];
    let productos = [];
    let pedidoActual = null;

    function mostrarEstado(mensaje, tipo = '') {
        estado.replaceChildren();
        if (tipo === 'error') estado.append(I.icono('error'));
        if (mensaje) estado.append(document.createTextNode(mensaje));
        estado.className = tipo === 'cargando' ? 'estado estado--cargando'
            : tipo === 'error' ? 'estado aviso aviso--error' : 'estado';
    }

    /** Resumen en etiquetas: total, con stock y sin stock. */
    function mostrarEstadisticas() {
        estadisticas.replaceChildren();
        if (productos.length === 0) return;
        const conExistencias = productos.filter((producto) => Number(producto.stock) > 0).length;
        const item = (texto, tipo) => {
            const li = I.crear('li');
            li.append(I.chip(texto, tipo));
            return li;
        };
        estadisticas.append(
            item(`${productos.length}${productos.length >= LIMITE ? '+' : ''} ${productos.length === 1 ? 'producto' : 'productos'}`),
            item(`${conExistencias} con stock`, 'exito'),
            item(`${productos.length - conExistencias} sin stock`, productos.length - conExistencias ? 'error' : ''),
        );
    }

    function dibujar() {
        cuerpo.replaceChildren();
        const visibles = conStock.checked ? productos.filter((producto) => Number(producto.stock) > 0) : productos;

        visibles.forEach((producto) => {
            const fila = I.crear('tr');
            const celda = (tituloCelda, valor, clase = '') => {
                const td = I.crear('td', clase, valor);
                td.dataset.titulo = tituloCelda;
                return td;
            };
            const stock = celda('Stock', null);
            stock.append(I.chipStock(producto.stock, producto.unidad));
            fila.append(
                celda('Descripción', producto.descripcion, 'tabla__principal'),
                celda('Código', producto.codigo, 'corto'),
                celda('Cuenta', producto.cuenta, 'corto'),
                celda('Unidad', producto.unidad),
                celda('Costo', I.monto(producto.pc), 'numero'),
                celda('Precio', I.monto(producto.pu), 'numero'),
                stock,
            );
            cuerpo.append(fila);
        });

        tabla.hidden = visibles.length === 0;
        titulo.textContent = `Productos de ${I.nombreAlmacen(listaAlmacenes, selectAlmacen.value)}`;
        mostrarEstadisticas();

        if (productos.length === 0) {
            mostrarEstado(texto.value.trim() ? 'Ningún producto coincide con el filtro.' : 'Este almacén no tiene productos.');
            return;
        }
        if (visibles.length === 0) {
            mostrarEstado('Ninguno de estos productos tiene stock.');
            return;
        }
        // Las etiquetas ya dan los totales: aquí solo se explica lo que no es evidente.
        const notas = [];
        if (conStock.checked) {
            notas.push(visibles.length === 1 ? 'Se muestra solo el producto que tiene stock.' : `Se muestran solo los ${visibles.length} productos que tienen stock.`);
        }
        if (productos.length >= LIMITE) notas.push(`Se muestran los primeros ${LIMITE}: usa el filtro para encontrar los demás.`);
        mostrarEstado(notas.join(' '));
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
