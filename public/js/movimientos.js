// Pantalla Entradas y salidas: arma la lista de productos y la envía a /datos/movimientos.
(() => {
    'use strict';

    const I = window.Inventario;
    const $ = (id) => document.getElementById(id);

    const formulario = $('mov-formulario');
    const aviso = $('mov-aviso');
    const campos = {
        documento: $('mov-documento'),
        fecha: $('mov-fecha'),
        turno: $('mov-turno'),
        tipo: $('mov-tipo'),
        detalle: $('mov-detalle'),
    };
    const productoTexto = $('mov-producto');
    const cantidad = $('mov-cantidad');
    const unidad = $('mov-unidad');
    const advertencia = $('mov-cantidad-advertencia');
    const tabla = $('mov-tabla');
    const cuerpo = $('mov-items');
    const vacia = $('mov-vacia');
    const total = $('mov-total');
    const conteo = $('mov-conteo');
    const botonBuscar = $('mov-buscar');
    const botonRegistrar = $('mov-registrar');

    let listaAlmacenes = [];
    let elegido = null;
    // Cada línea: { producto, cantidad }. Un producto aparece una sola vez: si se repite, se suma.
    let lineas = [];
    // Cuenta del producto que el servidor rechazó, para marcar su fila.
    let cuentaConError = '';
    let enviando = false;

    const opcionTipo = () => campos.tipo.selectedOptions[0];
    const restaStock = () => opcionTipo()?.dataset.resta === '1';
    const textoMovimiento = () => [campos.tipo.value, campos.detalle.value.trim()].filter(Boolean).join(' ');

    function mostrarTipo() {
        $('mov-tipo-nota').textContent = opcionTipo()?.dataset.ayuda ?? '';
    }

    function mostrarElegido() {
        if (!elegido) {
            productoTexto.textContent = 'Ningún producto elegido';
            productoTexto.dataset.vacio = '';
            unidad.textContent = '';
            revisarCantidad();
            return;
        }
        const chips = I.crear('span', 'datos-chips');
        chips.append(
            I.chipStock(elegido.stock, elegido.unidad),
            I.chip(I.nombreAlmacen(listaAlmacenes, elegido.almacen)),
            I.chip(`Costo ${I.monto(elegido.pc)}`),
        );
        productoTexto.replaceChildren(
            I.crear('span', 'dato-producto', elegido.descripcion),
            I.crear('span', 'dato-extra', `Código ${elegido.codigo} · Cuenta ${elegido.cuenta}`),
            chips,
        );
        delete productoTexto.dataset.vacio;
        unidad.textContent = elegido.unidad;
        revisarCantidad();
    }

    /** Prevención: avisa antes de enviar si la cantidad supera el stock que se conoce. */
    function revisarCantidad() {
        advertencia.textContent = '';
        if (!elegido || !restaStock()) return;
        const valor = I.leerNumero(cantidad.value);
        const yaEnLista = lineas.find((linea) => linea.producto.cuenta === elegido.cuenta)?.cantidad ?? 0;
        if (!Number.isNaN(valor) && valor + yaEnLista > Number(elegido.stock)) {
            advertencia.textContent = `Supera el stock disponible (${I.cantidad(elegido.stock)} ${elegido.unidad})${yaEnLista ? `, contando los ${I.cantidad(yaEnLista)} que ya están en la lista` : ''}.`;
        }
    }

    function dibujar() {
        cuerpo.replaceChildren();
        let suma = 0;

        lineas.forEach((linea, indice) => {
            const { producto } = linea;
            const subtotal = I.redondear(linea.cantidad * Number(producto.pc));
            suma += subtotal;

            const fila = I.crear('tr');
            const celda = (titulo, valor, clase = '') => {
                const td = I.crear('td', clase, valor);
                td.dataset.titulo = titulo;
                return td;
            };

            const celdaProducto = celda('Producto', producto.descripcion, 'tabla__principal');
            celdaProducto.append(I.crear('span', 'dato-extra', `Código ${producto.codigo} · Cuenta ${producto.cuenta}`));
            if (producto.cuenta === cuentaConError) {
                fila.classList.add('con-error');
                celdaProducto.append(I.crear('span', 'fila__error', 'Stock insuficiente: baja la cantidad o quítalo.'));
            }

            const celdaCantidad = celda('Cantidad', `${I.cantidad(linea.cantidad)} ${producto.unidad}`, 'numero');
            // Solo es un aviso: el servidor vuelve a revisar el stock al registrar.
            if (restaStock() && linea.cantidad > Number(producto.stock)) {
                fila.classList.add('sin-stock');
                celdaCantidad.append(I.crear('span', 'fila__aviso', `Hay ${I.cantidad(producto.stock)}`));
            }

            fila.append(
                celdaProducto,
                celda('Movimiento', textoMovimiento()),
                celdaCantidad,
                celda('Costo', I.monto(producto.pc), 'numero'),
                celda('Subtotal', I.monto(subtotal), 'numero'),
            );

            const accion = I.crear('td', 'tabla__accion');
            const quitar = I.boton('Eliminar', 'basura', 'boton boton--peligro boton--chico');
            quitar.setAttribute('aria-label', `Eliminar ${producto.descripcion} de la lista`);
            quitar.addEventListener('click', () => eliminar(indice));
            accion.append(quitar);
            fila.append(accion);

            cuerpo.append(fila);
        });

        tabla.hidden = lineas.length === 0;
        vacia.hidden = lineas.length > 0;
        total.textContent = I.monto(I.redondear(suma));
        conteo.textContent = lineas.length === 0 ? 'Sin productos'
            : `${lineas.length} ${lineas.length === 1 ? 'producto' : 'productos'} · ${campos.tipo.value}`;
        $('mov-borrar').disabled = lineas.length === 0;
    }

    function elegirProducto() {
        Buscador.abrir({
            almacen: elegido?.almacen ?? '',
            titulo: 'Buscar producto',
            alElegir: (producto) => {
                elegido = producto;
                mostrarElegido();
                I.errorEnCampo(cantidad, '');
                cantidad.focus();
            },
        });
    }

    function agregar() {
        if (!elegido) {
            I.avisar(aviso, 'advertencia', 'Primero elige un producto con «Buscar producto».');
            botonBuscar.focus();
            return;
        }
        const { valor, error } = I.validarCantidad(cantidad.value);
        if (error) {
            I.errorEnCampo(cantidad, error);
            cantidad.focus();
            return;
        }
        I.errorEnCampo(cantidad, '');
        I.limpiarAviso(aviso);

        const existente = lineas.find((linea) => linea.producto.cuenta === elegido.cuenta);
        if (existente) existente.cantidad = I.redondear(existente.cantidad + valor);
        else lineas.push({ producto: elegido, cantidad: valor });
        if (elegido.cuenta === cuentaConError) cuentaConError = '';

        elegido = null;
        cantidad.value = '';
        mostrarElegido();
        dibujar();
        botonBuscar.focus();
    }

    function eliminar(indice) {
        const [quitada] = lineas.splice(indice, 1);
        if (quitada.producto.cuenta === cuentaConError) cuentaConError = '';
        dibujar();
        I.avisar(aviso, 'info', `Se quitó ${quitada.producto.descripcion} de la lista.`);
        botonBuscar.focus();
    }

    function borrarTodo() {
        if (lineas.length === 0) return;
        if (!I.confirmar(`¿Borrar los ${lineas.length} productos de la lista? Esta acción no se puede deshacer.`)) return;
        lineas = [];
        cuentaConError = '';
        dibujar();
        I.avisar(aviso, 'info', 'Se vació la lista de productos.');
        botonBuscar.focus();
    }

    /** Revisa antes de enviar y deja el error junto al campo con problema. */
    function revisar() {
        I.marcarCampos(formulario);
        if (!campos.fecha.value) {
            I.errorEnCampo(campos.fecha, 'Indica la fecha.');
            return { mensaje: 'Falta la fecha del documento.', foco: campos.fecha };
        }
        if (campos.fecha.max && campos.fecha.value > campos.fecha.max) {
            I.errorEnCampo(campos.fecha, 'La fecha no puede ser futura.');
            return { mensaje: 'La fecha no puede ser futura.', foco: campos.fecha };
        }
        if (lineas.length === 0) return { mensaje: 'Agrega al menos un producto a la lista antes de registrar.', foco: botonBuscar };
        return null;
    }

    async function registrar(evento) {
        evento.preventDefault();
        if (enviando) return;

        const problema = revisar();
        if (problema) {
            I.avisar(aviso, 'error', problema.mensaje);
            problema.foco.focus();
            return;
        }

        const datos = {
            tipo: campos.tipo.value,
            detalle: campos.detalle.value.trim(),
            documento: campos.documento.value.trim(),
            fecha: campos.fecha.value,
            turno: Number(campos.turno.value),
            items: lineas.map((linea) => ({ cuenta: linea.producto.cuenta, cantidad: linea.cantidad })),
        };

        enviando = true;
        I.limpiarAviso(aviso);
        const respuesta = await I.mientras(botonRegistrar, 'Registrando…', () => I.pedir('datos/movimientos', { metodo: 'POST', datos }));
        enviando = false;

        if (!respuesta.ok) {
            // Se conserva todo lo escrito para que el usuario corrija y vuelva a intentar.
            const campoMal = I.marcarCampos(formulario, respuesta.campos);
            const conProblema = lineas.find((linea) => respuesta.mensaje.includes(linea.producto.descripcion));
            cuentaConError = conProblema?.producto.cuenta ?? '';
            dibujar();
            I.avisar(aviso, 'error', respuesta.mensaje, {
                titulo: 'No se registró el documento',
                errores: respuesta.errores,
                sesion: respuesta.sesion,
                enfocar: !campoMal,
            });
            campoMal?.focus();
            return;
        }

        const { dual, filas } = respuesta.datos;
        const productos = lineas.length;
        I.avisar(aviso, 'exito',
            `${opcionTipo().textContent}: ${productos} ${productos === 1 ? 'producto' : 'productos'}, ${filas} filas guardadas por un total de ${total.textContent}.`,
            { titulo: `Documento Nº ${dual} registrado`, enfocar: true });

        lineas = [];
        elegido = null;
        cuentaConError = '';
        campos.documento.value = '';
        campos.detalle.value = '';
        cantidad.value = '';
        mostrarElegido();
        dibujar();
    }

    botonBuscar.addEventListener('click', elegirProducto);
    $('mov-agregar').addEventListener('click', agregar);
    $('mov-borrar').addEventListener('click', borrarTodo);
    cantidad.addEventListener('keydown', (evento) => {
        // Enter en la cantidad agrega a la lista, no registra el documento.
        if (evento.key === 'Enter') {
            evento.preventDefault();
            agregar();
        }
    });
    cantidad.addEventListener('input', () => {
        I.errorEnCampo(cantidad, '');
        revisarCantidad();
    });
    campos.tipo.addEventListener('change', () => {
        mostrarTipo();
        revisarCantidad();
        dibujar();
    });
    campos.detalle.addEventListener('input', dibujar);
    Object.values(campos).forEach((campo) => campo.addEventListener('input', () => I.errorEnCampo(campo, '')));
    formulario.addEventListener('submit', registrar);
    // Enter en los demás campos no debe registrar por accidente.
    formulario.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter' && evento.target.matches('input')) evento.preventDefault();
    });

    I.almacenes().then((respuesta) => {
        if (respuesta.ok) listaAlmacenes = respuesta.datos;
    });
    mostrarTipo();
    mostrarElegido();
    dibujar();
})();
