// Pantalla Traslados: elige producto de origen y de destino y envía a /datos/traslados.
(() => {
    'use strict';

    const I = window.Inventario;
    const $ = (id) => document.getElementById(id);

    const formulario = $('tra-formulario');
    const aviso = $('tra-aviso');
    const fecha = $('tra-fecha');
    const resumen = $('tra-resumen');
    const botonTrasladar = $('tra-trasladar');
    const cantidadOrigen = $('tra-cantidad-origen');
    const cantidadDestino = $('tra-cantidad-destino');
    const notaOrigen = $('tra-cantidad-origen-nota');

    const lados = {
        origen: { almacen: $('tra-almacen-origen'), texto: $('tra-producto-origen'), unidad: $('tra-unidad-origen'), boton: $('tra-buscar-origen'), producto: null },
        destino: { almacen: $('tra-almacen-destino'), texto: $('tra-producto-destino'), unidad: $('tra-unidad-destino'), boton: $('tra-buscar-destino'), producto: null },
    };
    const otro = (nombre) => (nombre === 'origen' ? 'destino' : 'origen');

    let listaAlmacenes = [];
    let enviando = false;

    const almacenDe = (producto) => I.nombreAlmacen(listaAlmacenes, producto.almacen);

    function mostrarProducto(nombre) {
        const lado = lados[nombre];
        const producto = lado.producto;
        if (!producto) {
            lado.texto.textContent = 'Ningún producto elegido';
            lado.texto.dataset.vacio = '';
            lado.unidad.textContent = '';
        } else {
            const chips = I.crear('span', 'datos-chips');
            chips.append(I.chipStock(producto.stock, producto.unidad), I.chip(almacenDe(producto)));
            lado.texto.replaceChildren(
                I.crear('span', 'dato-producto', producto.descripcion),
                I.crear('span', 'dato-extra', `Código ${producto.codigo} · Cuenta ${producto.cuenta}`),
                chips,
            );
            delete lado.texto.dataset.vacio;
            lado.unidad.textContent = producto.unidad;
        }
        revisarStock();
        mostrarResumen();
    }

    /** Prevención: muestra el stock disponible y avisa si la cantidad lo supera. */
    function revisarStock() {
        const producto = lados.origen.producto;
        notaOrigen.className = 'campo__nota';
        if (!producto) {
            notaOrigen.textContent = '';
            return;
        }
        const valor = I.leerNumero(cantidadOrigen.value);
        if (!Number.isNaN(valor) && valor > Number(producto.stock)) {
            notaOrigen.className = 'campo__advertencia';
            notaOrigen.textContent = `Supera el stock disponible (${I.cantidad(producto.stock)} ${producto.unidad}).`;
        } else {
            notaOrigen.textContent = `Disponible: ${I.cantidad(producto.stock)} ${producto.unidad}.`;
        }
    }

    /** Cierre: resume en una frase lo que va a pasar antes de confirmar. */
    function mostrarResumen() {
        const origen = lados.origen.producto;
        const destino = lados.destino.producto;
        const { valor } = I.validarCantidad(cantidadOrigen.value);
        if (!origen || !destino || valor === undefined || origen.cuenta === destino.cuenta) {
            resumen.hidden = true;
            resumen.replaceChildren();
            return;
        }
        resumen.replaceChildren(
            I.icono('info'),
            I.crear('span', '', `Se restarán ${I.cantidad(valor)} ${origen.unidad} de ${origen.descripcion} (${almacenDe(origen)}) y se sumarán a ${destino.descripcion} (${almacenDe(destino)}).`),
        );
        resumen.hidden = false;
    }

    function buscar(nombre) {
        const lado = lados[nombre];
        Buscador.abrir({
            almacen: lado.almacen.value,
            titulo: nombre === 'origen' ? 'Producto de origen (sale)' : 'Producto de destino (entra)',
            alElegir: (producto) => {
                // Prevención: el mismo producto no puede ser origen y destino.
                if (lados[otro(nombre)].producto?.cuenta === producto.cuenta) {
                    I.errorEnCampo(lado.boton, `Ese producto ya es el de ${otro(nombre)}. Elige otro.`);
                    lado.boton.focus();
                    return;
                }
                I.errorEnCampo(lado.boton, '');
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
        I.errorEnCampo(cantidadOrigen, '');
        revisarStock();
        mostrarResumen();
    }

    /** Revisa antes de enviar y deja el error junto al campo con problema. */
    function revisar() {
        I.marcarCampos(formulario);
        Object.values(lados).forEach((lado) => I.errorEnCampo(lado.boton, ''));

        const falta = (lado, mensaje) => {
            I.errorEnCampo(lados[lado].boton, mensaje);
            return { mensaje, foco: lados[lado].boton };
        };
        if (!lados.origen.producto) return falta('origen', 'Elige el producto de origen.');
        if (!lados.destino.producto) return falta('destino', 'Elige el producto de destino.');
        if (lados.origen.producto.cuenta === lados.destino.producto.cuenta) {
            return falta('destino', 'El producto de destino debe ser distinto al de origen.');
        }
        const { error } = I.validarCantidad(cantidadOrigen.value);
        if (error) {
            I.errorEnCampo(cantidadOrigen, error);
            return { mensaje: error, foco: cantidadOrigen };
        }
        if (!fecha.value || (fecha.max && fecha.value > fecha.max)) {
            const mensaje = fecha.value ? 'La fecha no puede ser futura.' : 'Indica la fecha.';
            I.errorEnCampo(fecha, mensaje);
            return { mensaje, foco: fecha };
        }
        return null;
    }

    function limpiar() {
        lados.origen.producto = null;
        lados.destino.producto = null;
        cantidadOrigen.value = '';
        cantidadDestino.value = '';
        I.marcarCampos(formulario);
        Object.values(lados).forEach((lado) => I.errorEnCampo(lado.boton, ''));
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
        const respuesta = await I.mientras(botonTrasladar, 'Trasladando…', () => I.pedir('datos/traslados', { metodo: 'POST', datos }));
        enviando = false;

        if (!respuesta.ok) {
            // Se conserva lo elegido para que el usuario corrija y vuelva a intentar.
            let campoMal = I.marcarCampos(formulario, respuesta.campos);
            if (!campoMal && respuesta.mensaje.includes(origen.descripcion)) {
                I.errorEnCampo(cantidadOrigen, respuesta.mensaje);
                campoMal = cantidadOrigen;
            }
            I.avisar(aviso, 'error', respuesta.mensaje, {
                titulo: 'No se registró el traslado',
                errores: respuesta.errores,
                sesion: respuesta.sesion,
                enfocar: !campoMal,
            });
            campoMal?.focus();
            return;
        }

        I.avisar(aviso, 'exito',
            `${I.cantidad(cantidad)} ${origen.unidad} de ${origen.descripcion} (${almacenDe(origen)}) a ${destino.descripcion} (${almacenDe(destino)}).`,
            { titulo: `Traslado Nº ${respuesta.datos.dual} registrado`, enfocar: true });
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
    fecha.addEventListener('input', () => I.errorEnCampo(fecha, ''));
    $('tra-limpiar').addEventListener('click', () => {
        const hayDatos = lados.origen.producto || lados.destino.producto || cantidadOrigen.value;
        if (hayDatos && !I.confirmar('¿Limpiar los productos y la cantidad elegidos?')) return;
        limpiar();
        I.limpiarAviso(aviso);
        lados.origen.boton.focus();
    });
    formulario.addEventListener('submit', trasladar);

    mostrarProducto('origen');
    mostrarProducto('destino');
    cargarAlmacenes();
})();
