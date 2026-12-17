// Pantalla Traslados: elige producto de origen y de destino y envía a /datos/traslados.
(() => {
    'use strict';

    const I = window.Inventario;
    const $ = (id) => document.getElementById(id);

    const formulario = $('tra-formulario');
    const aviso = $('tra-aviso');
    const fecha = $('tra-fecha');
    const botonTrasladar = $('tra-trasladar');
    const cantidadOrigen = $('tra-cantidad-origen');
    const cantidadDestino = $('tra-cantidad-destino');
    const errorOrigen = $('tra-cantidad-origen-error');
    const notaOrigen = $('tra-cantidad-origen-nota');

    const lados = {
        origen: { almacen: $('tra-almacen-origen'), texto: $('tra-producto-origen'), unidad: $('tra-unidad-origen'), boton: $('tra-buscar-origen'), producto: null },
        destino: { almacen: $('tra-almacen-destino'), texto: $('tra-producto-destino'), unidad: $('tra-unidad-destino'), boton: $('tra-buscar-destino'), producto: null },
    };

    let listaAlmacenes = [];
    let enviando = false;

    function mostrarProducto(nombre) {
        const lado = lados[nombre];
        const producto = lado.producto;
        if (!producto) {
            lado.texto.textContent = 'Ningún producto elegido';
            lado.texto.dataset.vacio = '';
            lado.unidad.textContent = '';
        } else {
            lado.texto.replaceChildren(
                I.crear('span', 'dato-producto', producto.descripcion),
                I.crear('span', 'dato-extra', `Cuenta ${producto.cuenta} · Código ${producto.codigo} · Stock ${I.cantidad(producto.stock)} ${producto.unidad}`),
            );
            delete lado.texto.dataset.vacio;
            lado.unidad.textContent = producto.unidad;
        }
        if (nombre === 'origen') revisarStock();
    }

    function revisarStock() {
        const producto = lados.origen.producto;
        const valor = I.leerNumero(cantidadOrigen.value);
        if (!producto) {
            notaOrigen.textContent = '';
            return;
        }
        notaOrigen.textContent = !Number.isNaN(valor) && valor > Number(producto.stock)
            ? `Supera el stock disponible (${I.cantidad(producto.stock)} ${producto.unidad}).`
            : `Stock disponible: ${I.cantidad(producto.stock)} ${producto.unidad}.`;
    }

    function errorDeCantidad(mensaje) {
        errorOrigen.textContent = mensaje;
        if (mensaje) cantidadOrigen.setAttribute('aria-invalid', 'true');
        else cantidadOrigen.removeAttribute('aria-invalid');
    }

    function buscar(nombre) {
        const lado = lados[nombre];
        I.limpiarAviso(aviso);
        Buscador.abrir({
            almacen: lado.almacen.value,
            titulo: `Producto de ${nombre}`,
            alElegir: (producto) => {
                lado.producto = producto;
                // Si se eligió en otro almacén dentro del buscador, el almacén de la pantalla lo sigue.
                lado.almacen.value = producto.almacen;
                mostrarProducto(nombre);
                (nombre === 'origen' ? cantidadOrigen : lados.destino.boton).focus();
            },
        });
    }

    function cambiarAlmacen(nombre) {
        const lado = lados[nombre];
        if (lado.producto && lado.producto.almacen !== lado.almacen.value) {
            lado.producto = null;
            mostrarProducto(nombre);
        }
    }

    function copiarCantidad() {
        cantidadDestino.value = cantidadOrigen.value;
        errorDeCantidad('');
        revisarStock();
    }

    function revisar() {
        if (!lados.origen.producto) return { mensaje: 'Elige el producto de origen.', foco: lados.origen.boton };
        if (!lados.destino.producto) return { mensaje: 'Elige el producto de destino.', foco: lados.destino.boton };
        if (lados.origen.producto.cuenta === lados.destino.producto.cuenta) {
            return { mensaje: 'El producto de origen y el de destino deben ser distintos.', foco: lados.destino.boton };
        }
        const { error } = I.validarCantidad(cantidadOrigen.value);
        if (error) {
            errorDeCantidad(error);
            return { mensaje: error, foco: cantidadOrigen };
        }
        if (!fecha.value) return { mensaje: 'Indica la fecha.', foco: fecha };
        if (fecha.max && fecha.value > fecha.max) return { mensaje: 'La fecha no puede ser futura.', foco: fecha };
        return null;
    }

    function limpiar() {
        lados.origen.producto = null;
        lados.destino.producto = null;
        cantidadOrigen.value = '';
        cantidadDestino.value = '';
        errorDeCantidad('');
        I.marcarCampos(formulario);
        mostrarProducto('origen');
        mostrarProducto('destino');
    }

    async function trasladar(evento) {
        evento.preventDefault();
        if (enviando) return;

        const problema = revisar();
        if (problema) {
            I.avisar(aviso, 'error', problema.mensaje);
            problema.foco.focus();
            return;
        }

        const origen = lados.origen.producto;
        const destino = lados.destino.producto;
        const cantidad = I.leerNumero(cantidadOrigen.value);
        const datos = {
            cuenta_origen: origen.cuenta,
            cantidad_origen: cantidad,
            cuenta_destino: destino.cuenta,
            cantidad_destino: cantidad,
            fecha: fecha.value,
        };

        enviando = true;
        I.limpiarAviso(aviso);
        I.marcarCampos(formulario);
        const respuesta = await I.mientras(botonTrasladar, 'Trasladando…', () => I.pedir('datos/traslados', { metodo: 'POST', datos }));
        enviando = false;

        if (!respuesta.ok) {
            // Se conserva lo elegido para que el usuario corrija y vuelva a intentar.
            I.marcarCampos(formulario, respuesta.campos);
            I.avisar(aviso, 'error', respuesta.mensaje, { errores: respuesta.errores, sesion: respuesta.sesion, enfocar: true });
            return;
        }

        const almacenDe = (producto) => I.nombreAlmacen(listaAlmacenes, producto.almacen);
        I.avisar(aviso, 'exito',
            `Traslado Nº ${respuesta.datos.dual} registrado: ${I.cantidad(cantidad)} ${origen.unidad} de ${origen.descripcion} (${almacenDe(origen)}) a ${destino.descripcion} (${almacenDe(destino)}).`,
            { enfocar: true });
        limpiar();
    }

    async function cargarAlmacenes() {
        const respuesta = await I.almacenes();
        if (!respuesta.ok) {
            I.avisar(aviso, 'error', respuesta.mensaje, { sesion: respuesta.sesion });
            return;
        }
        listaAlmacenes = respuesta.datos;
        // Por omisión, el destino es el segundo almacén de la lista, si existe.
        I.llenarAlmacenes(lados.origen.almacen, listaAlmacenes, listaAlmacenes[0]?.cuenta);
        I.llenarAlmacenes(lados.destino.almacen, listaAlmacenes, (listaAlmacenes[1] ?? listaAlmacenes[0])?.cuenta);
    }

    Object.keys(lados).forEach((nombre) => {
        lados[nombre].boton.addEventListener('click', () => buscar(nombre));
        lados[nombre].almacen.addEventListener('change', () => cambiarAlmacen(nombre));
    });
    cantidadOrigen.addEventListener('input', copiarCantidad);
    $('tra-limpiar').addEventListener('click', () => {
        limpiar();
        I.limpiarAviso(aviso);
    });
    formulario.addEventListener('submit', trasladar);

    mostrarProducto('origen');
    mostrarProducto('destino');
    cargarAlmacenes();
})();
