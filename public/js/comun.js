// Funciones comunes a todas las pantallas. Todo texto se inserta con textContent.
window.Inventario = (() => {
    'use strict';

    const token = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    /** Crea un elemento con clase y texto opcionales. */
    function crear(etiqueta, clase = '', texto = null) {
        const elemento = document.createElement(etiqueta);
        if (clase) elemento.className = clase;
        if (texto !== null && texto !== undefined) elemento.textContent = String(texto);
        return elemento;
    }

    /** Ícono del sprite de la plantilla. Es decorativo: el texto del botón o aviso ya lo explica. */
    function icono(nombre) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'icono');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        const uso = document.createElementNS('http://www.w3.org/2000/svg', 'use');
        uso.setAttribute('href', `#i-${nombre}`);
        svg.append(uso);
        return svg;
    }

    /** Botón con ícono y texto. */
    function boton(texto, nombreIcono, clase = 'boton') {
        const elemento = crear('button', clase);
        elemento.type = 'button';
        if (nombreIcono) elemento.append(icono(nombreIcono));
        elemento.append(document.createTextNode(texto));
        return elemento;
    }

    /** Etiqueta pequeña con un dato. tipo: '', exito, error o aviso. */
    function chip(texto, tipo = '') {
        return crear('span', tipo ? `chip chip--${tipo}` : 'chip', texto);
    }

    /** Chip de stock: verde si hay, rojo si no hay. */
    function chipStock(stock, unidad = '') {
        const valor = Number(stock);
        if (valor <= 0) return chip('Sin stock', 'error');
        return chip(`Stock ${cantidad(valor)}${unidad ? ` ${unidad}` : ''}`, 'exito');
    }

    /** Convierte lo escrito en un número. Acepta coma o punto decimal. Devuelve NaN si no es válido. */
    function leerNumero(texto) {
        const limpio = String(texto ?? '').trim().replace(/\s/g, '').replace(',', '.');
        return /^\d+(\.\d+)?$|^\.\d+$/.test(limpio) ? Number(limpio) : NaN;
    }

    /** Valida una cantidad escrita por el usuario. Devuelve { valor } o { error }. */
    function validarCantidad(texto) {
        if (String(texto ?? '').trim() === '') return { error: 'Escribe la cantidad.' };
        const valor = leerNumero(texto);
        if (Number.isNaN(valor)) return { error: 'La cantidad debe ser un número, por ejemplo 4 o 1.5.' };
        if (valor <= 0) return { error: 'La cantidad debe ser mayor que 0.' };
        if (valor > 999999) return { error: 'La cantidad es demasiado grande.' };
        if (redondear(valor) !== valor) return { error: 'La cantidad admite como máximo 6 decimales.' };
        return { valor };
    }

    /** Redondea a 6 decimales, los mismos que guarda la base. */
    const redondear = (valor) => Math.round(Number(valor) * 1e6) / 1e6;

    const formatoCantidad = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 6 });
    const formatoMonto = new Intl.NumberFormat('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 6 });

    const cantidad = (valor) => formatoCantidad.format(Number(valor) || 0);
    const monto = (valor) => formatoMonto.format(Number(valor) || 0);

    /** Dirección completa de una ruta del sistema, aunque esté instalado en una subcarpeta. */
    function ruta(camino) {
        const raiz = document.querySelector('meta[name="url-base"]')?.content ?? location.origin;
        return `${raiz.replace(/\/+$/, '')}/${String(camino).replace(/^\/+/, '')}`;
    }

    /**
     * Pide datos al servidor. Nunca lanza error: devuelve { ok, estado, datos, mensaje, errores }.
     * mensaje y errores ya están listos para mostrarse al usuario.
     */
    async function pedir(url, { metodo = 'GET', datos = null, senal = undefined } = {}) {
        const opciones = {
            method: metodo,
            credentials: 'same-origin',
            signal: senal,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        };
        if (metodo !== 'GET') {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.headers['X-CSRF-TOKEN'] = token();
            opciones.body = JSON.stringify(datos ?? {});
        }

        let respuesta;
        try {
            respuesta = await fetch(ruta(url), opciones);
        } catch (error) {
            if (error.name === 'AbortError') return { ok: false, estado: 0, cancelado: true, datos: null, mensaje: '', errores: [] };
            return { ok: false, estado: 0, datos: null, errores: [], mensaje: 'No hay conexión con el servidor. Revisa tu red e inténtalo de nuevo.' };
        }

        let cuerpo = null;
        try {
            cuerpo = await respuesta.json();
        } catch {
            cuerpo = null;
        }

        if (respuesta.ok) {
            return { ok: true, estado: respuesta.status, datos: cuerpo, mensaje: '', errores: [] };
        }
        return { ok: false, estado: respuesta.status, datos: cuerpo, ...explicarError(respuesta.status, cuerpo) };
    }

    function explicarError(estado, cuerpo) {
        const errores = [];
        if (cuerpo && typeof cuerpo.errors === 'object' && cuerpo.errors !== null) {
            for (const lista of Object.values(cuerpo.errors)) {
                for (const texto of [].concat(lista)) {
                    if (!errores.includes(texto)) errores.push(String(texto));
                }
            }
        }
        const delServidor = cuerpo && typeof cuerpo.message === 'string' ? cuerpo.message : '';

        switch (estado) {
            case 401:
                return { mensaje: 'Tu sesión terminó. Vuelve a entrar para continuar.', errores: [], sesion: true };
            case 403:
                return { mensaje: delServidor || 'Tu usuario no tiene permiso para esta opción.', errores: [] };
            case 419:
                return { mensaje: 'La página caducó por inactividad. Vuelve a entrar e inténtalo de nuevo.', errores: [], sesion: true };
            case 422: {
                // Si hay una sola falla, el mensaje general ya la nombra.
                const mensaje = errores.length > 1 ? 'Revisa estos datos:' : (errores[0] || delServidor || 'Revisa los datos enviados.');
                return { mensaje, errores: errores.length > 1 ? errores : [], campos: cuerpo?.errors ?? {} };
            }
            case 429:
                return { mensaje: 'Demasiadas solicitudes seguidas. Espera un minuto e inténtalo de nuevo.', errores: [] };
            default:
                return { mensaje: 'Ocurrió un error en el servidor. Inténtalo de nuevo; si continúa, avisa al administrador.', errores: [] };
        }
    }

    const ICONOS_AVISO = { exito: 'exito', error: 'error', advertencia: 'advertencia', info: 'info' };

    /**
     * Muestra un aviso en el contenedor. tipo: exito, error, advertencia o info.
     * titulo es opcional y va en negrita. Si la sesión venció, agrega el enlace para volver a entrar.
     */
    function avisar(contenedor, tipo, mensaje, { titulo = '', errores = [], sesion = false, enfocar = false } = {}) {
        contenedor.replaceChildren();
        contenedor.className = `aviso aviso--${tipo}`;
        if (!mensaje) return;

        const cuerpo = crear('div', 'aviso__cuerpo');
        if (titulo) cuerpo.append(crear('p', 'aviso__titulo', titulo));
        cuerpo.append(crear('p', '', mensaje));
        if (errores.length) {
            const lista = crear('ul');
            errores.forEach((texto) => lista.append(crear('li', '', texto)));
            cuerpo.append(lista);
        }
        if (sesion) {
            const parrafo = crear('p');
            const enlace = crear('a', '', 'Volver a entrar');
            enlace.href = ruta('login');
            parrafo.append(enlace);
            cuerpo.append(parrafo);
        }
        contenedor.append(icono(ICONOS_AVISO[tipo] ?? 'info'), cuerpo);
        if (enfocar) {
            contenedor.tabIndex = -1;
            contenedor.focus();
        }
    }

    function limpiarAviso(contenedor) {
        contenedor.replaceChildren();
        contenedor.className = 'aviso';
    }

    /**
     * Muestra el error junto al campo: lo marca en rojo y escribe el texto en el elemento
     * con id "<id del campo>-error", que el campo ya nombra en aria-describedby.
     */
    function errorEnCampo(campo, mensaje) {
        if (!campo) return;
        const lugar = document.getElementById(`${campo.id}-error`);
        // aria-invalid solo vale en campos; un botón lleva el error solo en el texto que describe.
        if (campo.matches('input, select, textarea')) {
            if (mensaje) campo.setAttribute('aria-invalid', 'true');
            else campo.removeAttribute('aria-invalid');
        }
        if (lugar) {
            lugar.replaceChildren();
            if (mensaje) lugar.append(icono('error'), document.createTextNode(mensaje));
        }
    }

    /** Marca los campos que el servidor rechazó, según su atributo name, con su mensaje al lado. */
    function marcarCampos(formulario, campos = {}) {
        formulario.querySelectorAll('[aria-invalid="true"]').forEach((campo) => errorEnCampo(campo, ''));
        let primero = null;
        Object.entries(campos).forEach(([nombre, mensajes]) => {
            const campo = formulario.querySelector(`[name="${CSS.escape(nombre)}"]`);
            if (!campo) return;
            errorEnCampo(campo, [].concat(mensajes)[0] ?? 'Revisa este dato.');
            primero ??= campo;
        });
        return primero;
    }

    /** Desactiva el botón mientras dura la tarea y muestra un indicador de espera. */
    async function mientras(elemento, textoOcupado, tarea) {
        const contenido = [...elemento.childNodes];
        elemento.disabled = true;
        elemento.setAttribute('aria-busy', 'true');
        elemento.replaceChildren(crear('span', 'girando'), document.createTextNode(textoOcupado));
        try {
            return await tarea();
        } finally {
            elemento.disabled = false;
            elemento.removeAttribute('aria-busy');
            elemento.replaceChildren(...contenido);
        }
    }

    /** Pide confirmación antes de una acción que no se puede deshacer. */
    const confirmar = (pregunta) => window.confirm(pregunta);

    let almacenesPedidos = null;

    /** Lista de almacenes, pedida una sola vez por página. */
    function almacenes() {
        if (!almacenesPedidos) {
            almacenesPedidos = pedir('datos/almacenes').then((respuesta) => {
                if (!respuesta.ok) almacenesPedidos = null;
                return respuesta;
            });
        }
        return almacenesPedidos;
    }

    /** Llena un <select> con los almacenes y conserva la opción elegida si sigue existiendo. */
    function llenarAlmacenes(select, lista, elegido = '') {
        const anterior = elegido || select.value;
        select.replaceChildren();
        lista.forEach((almacen) => {
            const opcion = crear('option', '', `${almacen.cuenta} ${almacen.nombre}`);
            opcion.value = almacen.cuenta;
            select.append(opcion);
        });
        if (lista.some((almacen) => almacen.cuenta === anterior)) select.value = anterior;
    }

    const nombreAlmacen = (lista, cuenta) => lista.find((almacen) => almacen.cuenta === cuenta)?.nombre ?? cuenta;

    // Menú plegable en celular.
    function iniciarMenu() {
        const boton = document.getElementById('menu-boton');
        const menu = document.getElementById('menu-principal');
        if (!boton || !menu) return;

        const cambiar = (abrir) => {
            boton.setAttribute('aria-expanded', String(abrir));
            menu.classList.toggle('menu--abierto', abrir);
        };
        boton.addEventListener('click', () => cambiar(boton.getAttribute('aria-expanded') !== 'true'));
        document.addEventListener('keydown', (evento) => {
            if (evento.key === 'Escape' && boton.getAttribute('aria-expanded') === 'true') {
                cambiar(false);
                boton.focus();
            }
        });
    }

    iniciarMenu();

    return {
        crear, icono, boton, chip, chipStock, confirmar, errorEnCampo, ruta, leerNumero, validarCantidad, redondear, cantidad, monto,
        pedir, avisar, limpiarAviso, marcarCampos, mientras, almacenes, llenarAlmacenes, nombreAlmacen,
    };
})();
