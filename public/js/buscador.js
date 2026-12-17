// Componente buscador de productos. Lo usan Entradas y salidas y Traslados.
// Uso: Buscador.abrir({ almacen: '20801', titulo: 'Producto de origen', alElegir: (producto) => { ... } })
window.Buscador = (() => {
    'use strict';

    const { crear, icono, boton: crearBoton, chipStock, pedir, almacenes, llenarAlmacenes, cantidad, monto } = window.Inventario;

    const ventana = document.getElementById('buscador');
    if (!ventana) return null;

    const titulo = document.getElementById('buscador-titulo');
    const formulario = document.getElementById('buscador-formulario');
    const selectAlmacen = document.getElementById('buscador-almacen');
    const texto = document.getElementById('buscador-texto');
    const estado = document.getElementById('buscador-estado');
    const tabla = document.getElementById('buscador-tabla');
    const resultados = document.getElementById('buscador-resultados');
    const LIMITE = 100;

    let alElegir = null;
    let anterior = null;
    let pedidoActual = null;
    let espera = null;

    function mostrarEstado(mensaje, cargando = false) {
        estado.textContent = mensaje;
        estado.className = cargando ? 'estado estado--cargando' : 'estado';
    }

    function mostrarError(mensaje) {
        estado.replaceChildren(icono('error'), document.createTextNode(mensaje));
        estado.className = 'estado aviso aviso--error';
    }

    function filaProducto(producto) {
        const fila = crear('tr');
        const celda = (titulo, valor, clase = '') => {
            const td = crear('td', clase, valor);
            td.dataset.titulo = titulo;
            return td;
        };
        const stock = celda('Stock', null);
        stock.append(chipStock(producto.stock));
        fila.append(
            celda('Descripción', producto.descripcion, 'tabla__principal'),
            celda('Código', producto.codigo, 'corto'),
            celda('Precio', monto(producto.pu), 'numero'),
            stock,
            celda('Unidad', producto.unidad),
        );

        const accion = crear('td', 'tabla__accion');
        const boton = crearBoton('Elegir', 'check', 'boton boton--chico');
        boton.setAttribute('aria-label', `Elegir ${producto.descripcion}, stock ${cantidad(producto.stock)} ${producto.unidad}`);
        boton.addEventListener('click', () => elegir(producto));
        accion.append(boton);
        fila.append(accion);

        return fila;
    }

    async function buscar() {
        clearTimeout(espera);
        pedidoActual?.abort();
        const control = new AbortController();
        pedidoActual = control;

        const parametros = new URLSearchParams({ almacen: selectAlmacen.value, q: texto.value.trim() });
        mostrarEstado('Buscando productos…', true);
        ventana.querySelector('.buscador__cuerpo').setAttribute('aria-busy', 'true');

        const respuesta = await pedir(`datos/productos?${parametros}`, { senal: control.signal });
        if (respuesta.cancelado || pedidoActual !== control) return;

        ventana.querySelector('.buscador__cuerpo').removeAttribute('aria-busy');
        resultados.replaceChildren();

        if (!respuesta.ok) {
            tabla.hidden = true;
            mostrarError(respuesta.mensaje);
            return;
        }

        const productos = Array.isArray(respuesta.datos) ? respuesta.datos : [];
        if (productos.length === 0) {
            tabla.hidden = true;
            mostrarEstado(texto.value.trim() === ''
                ? 'Este almacén no tiene productos.'
                : 'No se encontraron productos. Prueba con menos palabras o revisa el almacén.');
            return;
        }

        productos.forEach((producto) => resultados.append(filaProducto(producto)));
        tabla.hidden = false;
        mostrarEstado(productos.length >= LIMITE
            ? `Se muestran los primeros ${LIMITE} productos. Escribe más palabras para afinar la búsqueda.`
            : `${productos.length} ${productos.length === 1 ? 'producto encontrado' : 'productos encontrados'}.`);
    }

    function elegir(producto) {
        const tarea = alElegir;
        // La pantalla decide dónde queda el foco después de elegir.
        anterior = null;
        cerrar();
        tarea?.(producto);
    }

    function cerrar() {
        clearTimeout(espera);
        pedidoActual?.abort();
        ventana.querySelector('.buscador__cuerpo').removeAttribute('aria-busy');
        if (ventana.open) ventana.close();
    }

    async function abrir({ almacen = '', titulo: textoTitulo = 'Buscar producto', alElegir: tarea } = {}) {
        alElegir = tarea;
        anterior = document.activeElement;
        titulo.textContent = textoTitulo;
        if (!ventana.open) ventana.showModal();
        texto.focus();
        texto.select();

        mostrarEstado('Cargando almacenes…', true);
        const respuesta = await almacenes();
        if (!respuesta.ok) {
            mostrarError(respuesta.mensaje);
            return;
        }
        llenarAlmacenes(selectAlmacen, respuesta.datos, almacen);
        buscar();
    }

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        buscar();
    });
    selectAlmacen.addEventListener('change', buscar);
    // Busca solo mientras se escribe, con una pequeña pausa.
    texto.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(buscar, 400);
    });
    document.getElementById('buscador-cerrar').addEventListener('click', cerrar);
    ventana.addEventListener('close', () => {
        clearTimeout(espera);
        pedidoActual?.abort();
        if (anterior && document.contains(anterior)) anterior.focus();
    });
    // Un clic fuera de la ventana la cierra.
    ventana.addEventListener('click', (evento) => {
        if (evento.target === ventana) cerrar();
    });

    return { abrir, cerrar };
})();
