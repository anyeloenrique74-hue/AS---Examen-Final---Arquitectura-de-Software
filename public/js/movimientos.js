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
    const errorCantidad = $('mov-cantidad-error');
    const tabla = $('mov-tabla');
    const cuerpo = $('mov-items');
    const vacia = $('mov-vacia');
    const total = $('mov-total');
    const botonRegistrar = $('mov-registrar');

    let elegido = null;
    // Cada línea: { producto, cantidad }. Un producto aparece una sola vez: si se repite, se suma.
    let lineas = [];
    let enviando = false;

    const restaStock = () => campos.tipo.selectedOptions[0]?.dataset.resta === '1';

    function textoMovimiento() {
        return [campos.tipo.value, campos.detalle.value.trim()].filter(Boolean).join(' ');
    }

    function mostrarElegido() {
        if (!elegido) {
            productoTexto.textContent = 'Ningún producto elegido';
            productoTexto.dataset.vacio = '';
            unidad.textContent = '';
            return;
        }
        productoTexto.replaceChildren(
            I.crear('span', 'dato-producto', `${elegido.codigo} ${elegido.descripcion}`),
            I.crear('span', 'dato-extra', `Cuenta ${elegido.cuenta} · Stock ${I.cantidad(elegido.stock)} ${elegido.unidad} · Costo ${I.monto(elegido.pc)}`),
        );
        delete productoTexto.dataset.vacio;
        unidad.textContent = elegido.unidad;
    }

    function errorDeCantidad(mensaje) {
        errorCantidad.textContent = mensaje;
        if (mensaje) cantidad.setAttribute('aria-invalid', 'true');
        else cantidad.removeAttribute('aria-invalid');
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
            const celdaCantidad = celda('Cantidad', `${I.cantidad(linea.cantidad)} ${producto.unidad}`, 'numero');
            // Solo es un aviso: el servidor vuelve a revisar el stock al registrar.
            if (restaStock() && linea.cantidad > Number(producto.stock)) {
                fila.classList.add('sin-stock');
                celdaCantidad.append(I.crear('span', 'dato-extra', `Supera el stock (${I.cantidad(producto.stock)})`));
            }

            fila.append(
                celda('Cuenta', producto.cuenta, 'corto'),
                celda('Movimiento', textoMovimiento()),
                celdaCantidad,
                celda('Producto', `${producto.codigo} ${producto.descripcion}`),
                celda('Costo', I.monto(producto.pc), 'numero'),
                celda('Subtotal', I.monto(subtotal), 'numero'),
            );

            const accion = I.crear('td', 'tabla__accion');
            const quitar = I.crear('button', 'boton boton--peligro', 'Eliminar');
            quitar.type = 'button';
            quitar.setAttribute('aria-label', `Eliminar ${producto.descripcion} de la lista`);
            quitar.addEventListener('click', () => eliminar(indice));
            accion.append(quitar);
            fila.append(accion);

            cuerpo.append(fila);
        });

        tabla.hidden = lineas.length === 0;
        vacia.hidden = lineas.length > 0;
        total.textContent = I.monto(I.redondear(suma));
    }

    function elegirProducto() {
        I.limpiarAviso(aviso);
        Buscador.abrir({
            almacen: elegido?.almacen ?? '',
            titulo: 'Buscar producto',
            alElegir: (producto) => {
                elegido = producto;
                mostrarElegido();
                errorDeCantidad('');
                cantidad.focus();
            },
        });
    }

    function agregar() {
        if (!elegido) {
            errorDeCantidad('');
            I.avisar(aviso, 'error', 'Primero elige un producto con «Buscar producto».', { enfocar: true });
            return;
        }
        const { valor, error } = I.validarCantidad(cantidad.value);
        if (error) {
            errorDeCantidad(error);
            cantidad.focus();
            return;
        }
        errorDeCantidad('');
        I.limpiarAviso(aviso);

        const existente = lineas.find((linea) => linea.producto.cuenta === elegido.cuenta);
        if (existente) existente.cantidad = I.redondear(existente.cantidad + valor);
        else lineas.push({ producto: elegido, cantidad: valor });

        elegido = null;
        cantidad.value = '';
        mostrarElegido();
        dibujar();
        $('mov-buscar').focus();
    }

    function eliminar(indice) {
        const [quitada] = lineas.splice(indice, 1);
        dibujar();
        I.avisar(aviso, 'info', `Se quitó ${quitada.producto.descripcion} de la lista.`);
        $('mov-buscar').focus();
    }

    function borrarTodo() {
        if (lineas.length === 0) return;
        if (!window.confirm('¿Borrar todos los productos de la lista?')) return;
        lineas = [];
        dibujar();
        I.avisar(aviso, 'info', 'Se vació la lista de productos.');
    }

    function revisar() {
        if (lineas.length === 0) return 'Agrega al menos un producto a la lista.';
        if (!campos.fecha.value) return 'Indica la fecha.';
        if (campos.fecha.max && campos.fecha.value > campos.fecha.max) return 'La fecha no puede ser futura.';
        return '';
    }

    async function registrar(evento) {
        evento.preventDefault();
        if (enviando) return;

        const problema = revisar();
        if (problema) {
            I.avisar(aviso, 'error', problema, { enfocar: true });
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
        I.marcarCampos(formulario);
        const respuesta = await I.mientras(botonRegistrar, 'Registrando…', () => I.pedir('datos/movimientos', { metodo: 'POST', datos }));
        enviando = false;

        if (!respuesta.ok) {
            // Se conserva todo lo escrito para que el usuario corrija y vuelva a intentar.
            I.marcarCampos(formulario, respuesta.campos);
            I.avisar(aviso, 'error', respuesta.mensaje, { errores: respuesta.errores, sesion: respuesta.sesion, enfocar: true });
            return;
        }

        const { dual, filas } = respuesta.datos;
        const tipo = campos.tipo.selectedOptions[0].textContent;
        I.avisar(aviso, 'exito', `Documento Nº ${dual} registrado: ${tipo}, ${lineas.length} ${lineas.length === 1 ? 'producto' : 'productos'} y ${filas} filas guardadas.`, { enfocar: true });

        lineas = [];
        elegido = null;
        campos.documento.value = '';
        campos.detalle.value = '';
        cantidad.value = '';
        mostrarElegido();
        dibujar();
    }

    $('mov-buscar').addEventListener('click', elegirProducto);
    $('mov-agregar').addEventListener('click', agregar);
    $('mov-borrar').addEventListener('click', borrarTodo);
    cantidad.addEventListener('keydown', (evento) => {
        // Enter en la cantidad agrega a la lista, no registra el documento.
        if (evento.key === 'Enter') {
            evento.preventDefault();
            agregar();
        }
    });
    cantidad.addEventListener('input', () => errorDeCantidad(''));
    campos.tipo.addEventListener('change', dibujar);
    campos.detalle.addEventListener('input', dibujar);
    formulario.addEventListener('submit', registrar);
    // Enter en los demás campos tampoco debe registrar por accidente.
    formulario.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter' && evento.target.matches('input:not([type="submit"])')) evento.preventDefault();
    });

    mostrarElegido();
    dibujar();
})();
