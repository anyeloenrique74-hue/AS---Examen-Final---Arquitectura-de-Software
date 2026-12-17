# Inventario Market Campo Verde: guía completa del equipo

Examen final de Arquitectura de Software, UNAS-FIIS. Este documento contiene todo el contexto: qué pide el cliente, qué arquitectura usamos, qué está hecho, qué falta, qué hace cada integrante y cómo se sube.

**Antes de empezar:** lee el documento completo, ubica tu nombre en la sección 5 y haz solo esa parte.

## 1. Cómo usar esta guía

| Integrante | Parte | Nombre para subir |
|---|---|---|
| **Darikson** (responsable principal) | Laravel A: acceso, roles, consultas y reporte | `darikson` |
| **Geraldine** | Laravel B: entradas, salidas y traslados | `geraldine` |
| **Andrea** | Base de datos Firebird | `andrea` |
| **Nicol** | Frontend | `nicol` |
| **Zahir** | Pruebas, integración y entrega | `zahir` |

La base ya está en GitHub. Cada uno la clona, la instala y empieza. Nadie espera a nadie:

```bash
git clone https://github.com/anyeloenrique74-hue/AS---Examen-Final---Arquitectura-de-Software.git inventario
cd inventario
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```

Se necesita PHP 8.3 o superior, Composer y Git. Con Laragon, usen su terminal.

**Cómo trabajar tu parte:**

1. Lee tu apartado de la sección 5 y las secciones 4, 6, 7 y 8, que fijan reglas, formatos y registros.
2. Crea o modifica solo tus archivos. Reemplaza por completo los que digan `PROVISIONAL`.
3. Termina todo de verdad: sin pendientes, sin datos fijos y sin código de ejemplo.
4. Prueba con `INVENTARIO_DATOS=memoria` y ejecuta `php artisan test`.
5. Corrige hasta cumplir tu lista "Terminado cuando".
6. Sube con `php subir.php tu_nombre "Descripción de lo hecho"`.

**Antes de la sustentación**, cada uno debe poder explicar su código, la arquitectura y el recorrido de un traslado.

### Qué está hecho y qué falta

La base común está terminada y probada, pero **el sistema todavía no está completo**. Avance al 17 de diciembre:

| Parte | Ya está | Falta |
|---|---|---|
| Base común | Estructura por capas, contratos, datos de prueba en memoria, 6 pruebas y `subir.php` | Nada |
| Darikson | Login con la clave del sistema anterior, roles, búsqueda de productos, almacenes, reporte y mensajes en español | Probarlo con usuarios reales cuando esté la conexión a Firebird |
| Geraldine | Las rutas responden "guardado", pero **no guardan nada** | Entradas, salidas y traslados reales |
| Andrea | Los dos scripts SQL, probados en una copia de la base | Conexión a Firebird y sus cuatro repositorios |
| Nicol | Plantilla y página de inicio mínimas | Todas las pantallas |
| Zahir | README mínimo | Pruebas de cada parte y documentos |

**Lo que ya se comprobó:**

- Las reglas de la sección 8 dan las mismas 5 filas de los Excel del examen, salvo las dos columnas que calcula Firebird.
- En una copia de la base, un traslado de `20801` a `20802` movió el stock solo con el trigger.
- El cifrado es reversible en sus 79 caracteres.
- Cinco subidas simultáneas con `subir.php` llegaron a `main` sin conflictos.

**La base `STORE.FDB` no está en GitHub**, porque tiene datos reales y supera los 100 MB. Darikson se la entrega a Andrea por USB. Los demás no la necesitan.

## 2. Qué pide el examen

Market Campo Verde ya usa un sistema de escritorio con base de datos Firebird. Hay que entregar un sistema web de inventario que trabaje junto con él. El cliente pidió:

- **a)** Entrar con **el mismo usuario y la misma clave** del sistema anterior. El rol `ADMIN` accede a todo; `ALMACEN`, solo a ajuste de stock, traslados y almacenes.
- **b)** Registrar **salidas y entradas** desde la web, en celular o tablet.
- **c)** **Transferir productos** entre almacenes.
- **d)** Que los registros del sistema anterior y del nuevo sean **compatibles**, sin diferencias que alteren la información o los reportes gerenciales.

Además, el enunciado dice:

- Laravel presentó lentitud en hosting barato. Hay que plantear primero una arquitectura más sencilla y mantenible (MVC, MVP, por capas, microservicios) **o verificar si la actual responde al cliente**.
- Los usuarios están en la tabla `FBUSERSV4`. La clave no usa bcrypt, sino el algoritmo propio de `cifrado.pas`.
- El buscador acepta cadenas separadas por punto y coma, y permite elegir el almacén.
- El sistema web debe generar registros similares a los de `salidas.xlsx` y `traslados.xlsx`.
- La entrega es un enlace Git por WhatsApp al docente, o una carpeta comprimida en USB.

Los archivos originales están en `docs/legacy/`. Ahí también están los dos Excel convertidos a JSON.

## 3. Arquitectura

### Comparación

| Opción | A favor | En contra | ¿Sirve aquí? |
|---|---|---|---|
| **MVC** | Simple; Laravel ya lo trae | Sola, la lógica termina en los controladores y es difícil de probar | Sí, solo para la parte web |
| **MVP** | Pantallas muy fáciles de probar | Pensada para escritorio o móvil; en web añade una clase por pantalla | No |
| **Microservicios** | Cada servicio crece por separado | Varios despliegues y transacciones repartidas. Un traslado debe guardarse completo o no guardarse | No |
| **Por capas** | Separa pantalla, reglas y datos; un solo despliegue; fácil de mantener y probar | Exige respetar los límites entre capas | **Sí: es la indicada** |

### Decisión

**Un monolito por capas, con MVC en la capa web y el patrón Repositorio para los datos.**

```
1. Presentación    Vistas Blade, JavaScript, controladores y middleware   (aquí está MVC)
        ↓
2. Aplicación      Servicios: coordinan cada operación y su transacción
        ↓
3. Dominio         Cifrado y armado de registros, en PHP puro
        
   Contratos       Interfaces que usan los servicios para pedir datos
        ↑
4. Infraestructura Repositorios: Firebird (real) o Memoria (pruebas)
```

**Por qué responde a lo que pide el cliente:**

| Necesidad | Cómo la resuelve |
|---|---|
| Clave con algoritmo propio | El cifrado es una clase del dominio. No se usa el login de Laravel ni bcrypt |
| Registros compatibles | Una sola clase arma cada tipo de registro y se compara con los Excel |
| Traslado completo o nada | Un solo proceso y una sola base permiten una transacción real |
| Un solo stock | La web escribe en la misma base Firebird; no hay copias que sincronizar |
| Cambiar de tecnología | El dominio no depende de Laravel y se puede llevar a PHP simple |

### Por qué seguimos con Laravel

El problema descrito es de lentitud en hosting barato, no de funciones que falten. La decisión es conservar Laravel como capa web delgada y quitarle peso:

- Sin Eloquent, migraciones, colas ni compilación con Node.
- Sesión y caché en archivos, sin consultas extra a la base.
- Búsquedas limitadas a 100 productos y reportes a 500 filas.
- En producción: `composer install --no-dev --optimize-autoloader` y `php artisan optimize`, con OPcache activo y `APP_DEBUG=false`.

**Condición del despliegue:** el servidor debe tener la extensión `pdo_firebird` y poder conectarse a la base. Muchos hosting compartidos no lo permiten. Recomendamos la misma PC o red local donde está Firebird, o un VPS. El puerto de Firebird no debe quedar abierto a internet.

**Patrones usados:** Repositorio (datos), Inyección de dependencias (contratos), Capa de servicios (operaciones) y Middleware (roles).

## 4. Reglas para todos

**La base ya funciona.** Incluye contratos, configuración, repositorios en memoria, versiones provisionales de lo que falta y scripts SQL.

1. **Cada archivo tiene un solo dueño** (sección 5 y `duenos.json`). No modifiques archivos ajenos, ni siquiera para corregir un error: avisa a su dueño.
2. Los archivos marcados `PROVISIONAL` existen para que nadie espere. **Su dueño los reemplaza por completo**; los demás los usan como están.
3. Trabaja con `INVENTARIO_DATOS=memoria`. No necesitas Firebird, salvo que seas Andrea. Para reiniciar los datos de prueba, borra `storage/app/memoria.json`.
4. No cambies nombres de clases, métodos, rutas, claves de sesión ni campos JSON de esta guía.
5. No ejecutes `composer require`, `composer update`, `npm install` ni formateadores sobre todo el proyecto.
6. Los controladores solo reciben y responden. Las reglas van en servicios y dominio. El SQL va solo en `app/Infraestructura/Firebird/`.
7. `app/Dominio/` no usa nada de Laravel.
8. Todo en español: nombres, mensajes y comentarios. Comentarios breves y solo donde aclaren algo.
9. Nunca subas `.env`, `STORE.FDB` ni claves reales.
10. Toda consulta SQL usa parámetros. Toda salida en Blade usa `{{ }}`. Todo `POST` lleva token CSRF.

**Usuarios de prueba en memoria:**

| Usuario | Clave | Rol |
|---|---|---|
| `ADMIN` | `admin1` | `ADMIN` |
| `ALMACEN` | `almacen1` | `ALMACEN` |
| `VENDEDOR` | `vende123` | `VENDEDOR` (no puede entrar) |

**Sesión:** tres claves, `nick`, `nombre` y `rol`.

**Contratos** en `app/Contratos/`, ya conectados. Se piden en el constructor y Laravel entrega la versión correcta:

```php
UsuarioRepositorio::buscarPorNick(string $nick): ?array          // nick, categoria, clave (cifrada), nombre
ProductoRepositorio::buscar(string $almacen, array $palabras): array
ProductoRepositorio::porCuenta(string $cuenta): ?array           // bloquea la fila dentro de una transacción
AlmacenRepositorio::listar(): array                              // cuenta, nombre
RegistroRepositorio::enTransaccion(callable $tarea): mixed
RegistroRepositorio::siguienteNumero(): int
RegistroRepositorio::insertar(array $fila): void
RegistroRepositorio::listar(string $desde, string $hasta): array
```

Un producto tiene: `cuenta`, `codigo`, `descripcion`, `unidad`, `almacen`, `pc` (costo), `pu` (precio) y `stock`.

## 5. Parte de cada integrante

### Darikson: Laravel A (acceso, roles, consultas y reporte)

**Archivos:**

```
routes/acceso.php                                  (reemplazar)
app/Dominio/CifradoLegacy.php                      (reemplazar)
app/Http/Middleware/VerificarRol.php               (reemplazar)
app/Servicios/AccesoServicio.php
app/Http/Controllers/AccesoController.php
app/Http/Controllers/ProductoController.php
app/Http/Controllers/AlmacenController.php
app/Http/Controllers/ReporteController.php
resources/views/acceso/login.blade.php
resources/views/reportes/movimientos.blade.php
Todo archivo de la base que no tenga otro dueño
```

**Tareas:**

- [x] **`CifradoLegacy`**: pasa `docs/legacy/cifrado.pas` a PHP, con los métodos estáticos `encriptar()` y `desencriptar()`. Son 79 caracteres con equivalencia única; los demás quedan igual. Usa `strtr()` con un arreglo.
- [x] **`AccesoServicio::entrar(string $nick, string $clave): ?array`**: devuelve `nick`, `nombre` y `rol`, o `null`. Cifra lo que escribió el usuario y lo compara con la clave guardada usando `hash_equals()`. No la pases a bcrypt ni la modifiques, porque el sistema anterior dejaría de reconocerla.
- [x] **Login y salida**: al entrar, regenera la sesión; al salir, invalídala. Limita los intentos con `throttle:10,1`. Si falla, muestra un solo mensaje: "Usuario o clave incorrectos".
- [x] **`VerificarRol`**: quita el ingreso automático provisional. Sin sesión, redirige a `/login` (o responde 401 si pide JSON). Con un rol no permitido, responde 403.
- [x] Solo entran `ADMIN` y `ALMACEN`. Un `VENDEDOR` con clave correcta recibe: "Tu usuario no tiene acceso al sistema web".
- [x] **Productos y almacenes**: mueve las consultas provisionales a controladores. Separa el texto por `;`, quita espacios y descarta partes vacías.
- [x] **Reporte de movimientos por fechas**, solo para `ADMIN`: `NOREG`, fecha, detalle, cuenta, cantidad, monto, usuario y `DUAL`. Por defecto, los últimos 30 días.
- [x] Las vistas extienden `layouts.app` y usan `@section('titulo')`, `@section('contenido')` y `@push('scripts')`.

**Terminado cuando:**

- [x] `encriptar('almacen1')` da `6h76:L;j` y `desencriptar` lo devuelve.
- [x] Entran `ADMIN` y `ALMACEN`; `VENDEDOR` y una clave errónea, no.
- [x] `ALMACEN` recibe 403 en el reporte, y sin sesión todo lleva al login.

### Geraldine: Laravel B (entradas, salidas y traslados)

**Archivos:**

```
routes/movimientos.php                             (reemplazar)
app/Dominio/ArmadorMovimiento.php                  (reemplazar)
app/Dominio/ArmadorTraslado.php                    (reemplazar)
app/Dominio/StockInsuficiente.php                  (reemplazar si hace falta)
app/Servicios/MovimientoServicio.php
app/Servicios/TrasladoServicio.php
app/Http/Controllers/MovimientoController.php
app/Http/Controllers/TrasladoController.php
app/Http/Requests/MovimientoRequest.php
app/Http/Requests/TrasladoRequest.php
```

**Tareas:**

- [ ] **`ArmadorMovimiento::armar()` y `ArmadorTraslado::armar()`**: conserva las firmas que ya están escritas. Devuelven las filas de `REGISTRO` de la sección 8, sin tocar la base.
- [ ] **`MovimientoServicio::registrar(array $datos, string $nick): array`** y **`TrasladoServicio::trasladar(array $datos, string $nick): array`**: devuelven `dual` y `filas`.
- [ ] Dentro de **una sola** `enTransaccion()`: buscar los productos con `porCuenta()`, validar el stock, armar las filas e insertarlas en orden. Si algo falla, no se guarda nada.
- [ ] Si un producto aparece dos veces en el mismo documento, suma sus cantidades antes de validar el stock.
- [ ] Validaciones: al menos un producto, cantidad mayor que 0, fecha válida y no futura, tipo permitido, cuentas existentes, stock suficiente en salidas y traslados, y origen distinto de destino.
- [ ] En esta versión, un traslado exige la misma cantidad en origen y destino.
- [ ] El `nick` sale de la sesión, y los precios, de la base. Nunca los aceptes desde el navegador.
- [ ] No actualices el stock a mano: lo recalcula la base al insertar.
- [ ] Los errores de negocio responden 422 con un mensaje claro que nombra el producto.

**Terminado cuando:**

- [ ] Repetir la salida y el traslado del examen produce filas iguales a `docs/legacy/salidas.json` y `docs/legacy/traslados.json`.
- [ ] Una salida mayor que el stock responde 422 y no guarda ninguna fila.

### Andrea: base de datos Firebird

**Archivos:**

```
app/Infraestructura/Firebird/Conexion.php
app/Infraestructura/Firebird/UsuarioFirebird.php
app/Infraestructura/Firebird/ProductoFirebird.php
app/Infraestructura/Firebird/AlmacenFirebird.php
app/Infraestructura/Firebird/RegistroFirebird.php
app/Console/Commands/VerificarFirebird.php
database/firebird/                                 (scripts ya escritos y probados)
docs/BASE_DE_DATOS.md
```

**Preparación:** instala Firebird 3, pide a Darikson la base `STORE.FDB` y **trabaja sobre una copia**. Activa `extension=pdo_firebird` en `php.ini`. En `.env`, pon `INVENTARIO_DATOS=firebird`, la ruta y la clave de `SYSDBA` de tu instalación. Ejecuta los dos scripts una sola vez:

```bash
isql -user SYSDBA -password TU_CLAVE -i database/firebird/01_usuario_almacen.sql localhost:C:/ruta/copia.fdb
isql -user SYSDBA -password TU_CLAVE -i database/firebird/02_segundo_almacen.sql localhost:C:/ruta/copia.fdb
```

**Tareas:**

- [ ] **`Conexion`**: un único PDO, creado al primer uso con `config('inventario.firebird')`, con errores como excepciones. Si no conecta, muestra un mensaje claro sin revelar la clave.
- [ ] Los cuatro repositorios cumplen los contratos de `app/Contratos/` y devuelven **las mismas claves y tipos** que los de `app/Infraestructura/Memoria/`. PDO entrega los números como texto: conviértelos a `float` o `int`.
- [ ] **`UsuarioFirebird`**: `UPPER(NICK) = UPPER(?)`.
- [ ] **`ProductoFirebird`**: `cuenta` = `LINK`, `almacen` = `ULINK`, `codigo` = `PRODUCTO`, `descripcion` = `DETALLE`, `stock` = `CANTIDAD`. Una condición `CONTAINING` por palabra, sobre descripción o código, y `SELECT FIRST 100`.
- [ ] `porCuenta()` agrega `WITH LOCK` cuando hay una transacción abierta.
- [ ] **`AlmacenFirebird`**: cuentas con `ULINK = '208'`.
- [ ] **`RegistroFirebird`**: `siguienteNumero()` usa `SELECT GEN_ID(GENNROREG, 1) FROM RDB$DATABASE`, nunca `MAX(NOREG) + 1`. `insertar()` valida los nombres de columnas contra una lista fija.
- [ ] **`php artisan inventario:verificar`**: comprueba conexión, tablas, trigger, usuario `ALMACEN` y los dos almacenes. Con `--dual=NUMERO`, muestra las filas de ese documento.
- [ ] **`docs/BASE_DE_DATOS.md`**: tablas, triggers, instalación y scripts.

**Terminado cuando:**

- [ ] `php artisan inventario:verificar` pasa completo sobre la copia.
- [ ] Insertar una fila cambia `CUENTAS.CANTIDAD` sin ningún `UPDATE` tuyo.
- [ ] Una excepción dentro de `enTransaccion()` no deja filas guardadas.

### Nicol: frontend

**Archivos:**

```
routes/pantallas.php                               (reemplazar)
resources/views/layouts/app.blade.php              (reemplazar)
resources/views/inicio.blade.php                   (reemplazar)
resources/views/movimientos.blade.php
resources/views/traslados.blade.php
resources/views/almacenes.blade.php
resources/views/componentes/buscador.blade.php
public/css/inventario.css
public/js/  (comun.js, buscador.js, movimientos.js, traslados.js, almacenes.js)
```

Las rutas de datos ya responden, así que puedes probar todo desde el inicio.

**Tareas:**

- [ ] **Plantilla general**: conserva `@yield('titulo')`, `@yield('contenido')`, `@stack('scripts')` y la etiqueta `csrf-token`, porque Darikson los usa. Debe verse bien sin sesión, para la pantalla de login.
- [ ] **Menú según `session('rol')`**: Inicio, Entradas y salidas, Traslados, Almacenes y, solo para `ADMIN`, Reporte. Con el nombre del usuario y un botón de salir (`POST /logout`).
- [ ] **Entradas y salidas**, según `docs/legacy/formSalidas.jpg`: documento, fecha, turno, tipo, detalle, producto, cantidad, agregar, eliminar, borrar todo, lista con subtotales y total.
- [ ] **Traslados**, según `docs/legacy/formTraslados.jpg`: almacén, producto y cantidad de origen y de destino, y fecha. La cantidad de destino copia la de origen.
- [ ] **Buscador**, según `docs/legacy/Buscador.jpg`: almacén, texto separado por `;` y resultados con descripción, precio, stock y unidad. Es un componente único que usan las dos pantallas.
- [ ] **Almacenes**: elegir un almacén y ver sus productos con stock.
- [ ] Rutas con `Route::view()` dentro de `rol:ADMIN,ALMACEN`.
- [ ] **Móvil primero**: funciona desde 360 px sin desplazamiento horizontal, con botones de al menos 44 px, letra de 16 px en los campos e `inputmode="decimal"` en cantidades. En celular, las tablas se muestran como tarjetas.
- [ ] Cada campo con su etiqueta, foco visible, buen contraste y uso con teclado.
- [ ] Estados claros: cargando, sin resultados, error del servidor y éxito con el número de documento. Desactiva el botón mientras se envía.
- [ ] Inserta los textos con `textContent`, nunca con `innerHTML`. CSS y JavaScript simples, sin CDN.

**Terminado cuando:**

- [ ] Se registra una salida de dos productos y un traslado en 360, 768 y 1280 px.
- [ ] Un error 422 se muestra sin perder lo que el usuario escribió.

### Zahir: pruebas, integración y entrega

**Archivos:**

```
tests/Unit/CifradoLegacyTest.php
tests/Unit/ArmadorMovimientoTest.php
tests/Unit/ArmadorTrasladoTest.php
tests/Feature/AccesoTest.php
tests/Feature/ConsultasTest.php
tests/Feature/MovimientoTest.php
tests/Feature/TrasladoTest.php
README.md                                          (reemplazar)
docs/ARQUITECTURA.md
docs/COMPARACION_REGISTROS.md
docs/SUSTENTACION.md
docs/capturas/
```

Escribe las pruebas con esta guía, sin esperar el código. Al inicio fallarán con "Pendiente: Darikson" o "Pendiente: Geraldine"; pasarán cuando suban su parte. Puedes subirlas igual.

**Pruebas mínimas:**

| Prueba | Resultado esperado |
|---|---|
| Cifrar `almacen1` y `admin1` | `6h76:L;j` y `6N70;j` |
| Cifrar y descifrar los 79 caracteres | Vuelve el texto original |
| Cifrar un espacio o un punto | Queda igual |
| Entrar con clave correcta, incorrecta y como `VENDEDOR` | Entra, no entra y no entra |
| `ALMACEN` abre el reporte / los traslados | 403 / 200 |
| Buscar `ajinomen;PICANTE` | Un solo producto |
| Salida del examen, con usuario `SYSDBA` | Igual a `docs/legacy/salidas.json` |
| Traslado del examen, después de esa salida | Igual a `docs/legacy/traslados.json` |
| Salida con 3 productos | 6 filas con el mismo `DUAL`; primero las 3 de la cuenta |
| Entrada (`Sobrantes`) | El stock sube |
| Salida mayor que el stock, o el mismo producto repetido hasta superarlo | 422 y ninguna fila |
| Traslado de `20801` a `20802` | Resta en uno y suma en el otro |
| Enviar otro `nick` o precio desde el navegador | Se ignora |

Los datos en memoria empiezan en el número 642951. Por eso, al repetir la salida y luego el traslado del examen, `NOREG` y `DUAL` también coinciden. Para comparar, trata `""` y `null` como iguales, y omite `FECHADETALLE` y `UNIDADPRODUCTO`, que las calcula Firebird.

**Documentos:**

- [ ] **`ARQUITECTURA.md`**: desarrolla la sección 3, con diagrama, comparación, decisión, consecuencias y despliegue.
- [ ] **`COMPARACION_REGISTROS.md`**: tabla columna por columna entre los Excel y lo que genera la web.
- [ ] **`SUSTENTACION.md`**: guion de la demostración y preguntas probables con respuesta.
- [ ] **`README.md`**: instalación, usuarios de prueba, capturas y aporte de cada integrante.

**Terminado cuando:**

- [ ] `php artisan test` pasa completo con las partes de todos.
- [ ] El proyecto se instala desde cero siguiendo el README, en otra carpeta.
- [ ] La revisión final (sección 10) está completa y el enlace fue enviado.

## 6. Formato de datos entre frontend y backend

Los `POST` envían JSON con las cabeceras `X-CSRF-TOKEN` y `Accept: application/json`.

| Ruta | Método | Dueño | Roles |
|---|---|---|---|
| `/login` | GET, POST (`nick`, `clave`) | Darikson | Todos |
| `/logout` | POST | Darikson | Con sesión |
| `/datos/productos?almacen=20801&q=ajinomen;Gallina` | GET | Darikson | Ambos |
| `/datos/almacenes` | GET | Darikson | Ambos |
| `/reportes/movimientos?desde=2026-12-01&hasta=2026-12-31` | GET | Darikson | `ADMIN` |
| `/datos/movimientos` | POST | Geraldine | Ambos |
| `/datos/traslados` | POST | Geraldine | Ambos |
| `/`, `/movimientos`, `/traslados`, `/almacenes` | GET | Nicol | Ambos |

**Productos:**

```json
[{ "cuenta": "2080100000053", "codigo": "7754487002875", "descripcion": "Ajinomen Gallina 50g",
   "unidad": "NIU", "almacen": "20801", "pc": 3.4, "pu": 4.5, "stock": 20 }]
```

**Almacenes:**

```json
[{ "cuenta": "20801", "nombre": "Market Campo Verde" }]
```

**Registrar entrada o salida.** `tipo`: `Merma` o `Salidas` (restan) y `Sobrantes` (suma). `turno`: 0 Mañana, 1 Tarde, 2 Noche. `detalle` (máximo 60) y `documento` (máximo 16) pueden ir vacíos:

```json
{ "tipo": "Merma", "detalle": "POR CONTEO EN PRODUCTOS", "documento": "123456",
  "fecha": "2026-12-16", "turno": 0,
  "items": [{ "cuenta": "2080100000005", "cantidad": 4 }] }
```

**Registrar traslado:**

```json
{ "cuenta_origen": "2080100000053", "cantidad_origen": 2,
  "cuenta_destino": "2080100000054", "cantidad_destino": 2, "fecha": "2026-12-16" }
```

**Respuestas:** 201 con `{ "dual": 642952, "filas": 2 }`, o 422 con `{ "message": "Stock insuficiente de 220 Energy 330ml" }`. Las validaciones de Laravel agregan `errors`.

## 7. Base de datos del sistema anterior

Es Firebird 3, con textos en `WIN1252`. La conexión usa `charset=UTF8` y Firebird convierte.

**`FBUSERSV4`** (usuarios): `NICK` VARCHAR(32), clave primaria; `CATEGORIA` VARCHAR(24); `CLAVE` VARCHAR(18), cifrada; `NOMBRE` VARCHAR(32). En la base original solo existen las categorías `ADMIN` y `VENDEDOR`.

**`CUENTAS`** (árbol de cuentas, almacenes y productos). `LINK` es el código y `ULINK`, el de su padre:

```
208 Almacenes
 └─ 20801 Market Campo Verde
     ├─ 2080100000005  220 Energy 330ml
     └─ 2080100000053  Ajinomen Gallina 50g
593109 Mermas
5932   Utilidades Empresa
```

Columnas que usamos: `DETALLE` (nombre), `PRODUCTO` (código de barras), `UNIDAD`, `CANTIDAD` (stock), `MONTO` (valor), `PC` (costo) y `PU` (precio).

**`REGISTRO`** (movimientos, más de 600 mil filas). Columnas que se pueden insertar:

```
NOREG, FECHA, DETALLE, UNIDAD, PRODUCTO, CALCULO, CANCELADO, RESTO, TURNO, TIPO_SESION, NICK,
CODIGO_VENDEDOR, RESPONSABLE, ULINK, DUAL, CANTIDAD, PC, PV, MONTO, NUMOP, IGV, PU, SUBTOTAL,
PUNTOVENTA, VVUNIT, VVITEM, TIPOAFECTACION, ITEM, TIPOOPERACION, PU_OR, ESPRODUCTO, DNIATIENDE,
DNIMEDICO, PAGOXORDENAR, PAGOXATENDER, RCPNUMOP, REFERENCIA, CODIGOSUNAT, MULTIPLO, PESO, PMAYOR
```

- `FECHADETALLE` y `UNIDADPRODUCTO` son **calculadas**: incluirlas en un `INSERT` da error.
- `DETALLE` admite 250 caracteres. Las cantidades y los montos tienen 6 decimales.
- `NOREG` sale del generador `GENNROREG`.

**Trigger `RECALCULO_R_INSERTAR`:** después de cada inserción, suma `MONTO` y `CANTIDAD` de todas las filas con ese `ULINK` y los guarda en `CUENTAS`. Si `CANTIDAD` es `NULL`, solo recalcula el monto. Por eso **el stock nunca se actualiza a mano**.

## 8. Cómo deben quedar los registros

Es lo central del requisito d.

### Entradas y salidas

Cada producto genera **dos filas**: una en la cuenta que explica el movimiento y otra en el producto.

| Tipo | Movimiento | Cuenta que lo explica | Signo en esa cuenta | Signo en el producto |
|---|---|---|---|---|
| `Merma` | Salida | `593109` | + | - |
| `Salidas` | Salida | `5932` | + | - |
| `Sobrantes` | Entrada | `5932` | - | + |

`Merma` sale del Excel. `Salidas` y `Sobrantes` salen de registros reales de la base, porque el examen no trae un Excel de entradas.

**Numeración:**

1. Pide un número para `DUAL`. No se usa en ninguna fila.
2. Numera las filas de la cuenta que explica el movimiento, una por producto.
3. Numera las filas de los productos, en el mismo orden.

Todas las filas del documento llevan el mismo `DUAL`.

| Columna | Fila de la cuenta | Fila del producto |
|---|---|---|
| `DETALLE` | `Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;` | `Stock ` + el mismo texto, cortado a 64 caracteres |
| `UNIDAD` | `NIU` | `NIU` |
| `PRODUCTO` | Código de barras | Código de barras |
| `ULINK` | `593109` | Cuenta del producto |
| `CANTIDAD` | `4` | `-4` |
| `PC` y `PV` | Costo del producto (`1.2`) | Igual |
| `MONTO` | `4.8` | `-4.8` |
| `TIPO_SESION` | `3` | `3` |
| `TURNO` | El elegido (`0` = Mañana) | Igual |
| `CALCULO` y `CANCELADO` | `0` | `0` |
| `NICK` y `CODIGO_VENDEDOR` | Usuario que registra | Igual |
| `RESPONSABLE` y `NUMOP` | Texto vacío | Texto vacío |

`FECHA`, `NOREG` y `DUAL` van siempre. Las demás quedan en `NULL`, incluido `RESTO`.

**Texto de `DETALLE`:** tipo + espacio + detalle + ` Doc Nº` + documento + `;` + espacio + cantidad + espacio + unidad + espacio + código + `;`. Sin documento, se omite ` Doc Nº...;`. Sin detalle ni documento, quedan dos espacios:

- Cuenta: `Sobrantes  14 NIU 072546110314;` con cantidad `-14`.
- Producto: `Stock Sobrantes  -14.00 NIU 072546110314;` con cantidad `14`. Solo en `Sobrantes`, este texto lleva la cantidad negativa con dos decimales.

### Traslados

Cada traslado genera **tres filas**. El `DUAL` de las tres es el `NOREG` de la primera.

| Columna | 1. Sale del origen | 2. Entra al destino | 3. Diferencia |
|---|---|---|---|
| `DETALLE` | `TRASLADO A ` + producto destino | `TRASLADO DE ` + producto origen | `Dif. por traslado de productos ` + cuenta origen + ` a ` + cuenta destino |
| `ULINK` | Cuenta origen | Cuenta destino | Cuenta destino |
| `UNIDAD` | `NIU` | `NIU` | `NULL` |
| `CANTIDAD` | `-2` | `2` | **`NULL`** (no 0) |
| `PC` y `PV` | Costo del origen (`3.4`) | Costo del destino (`3.4`) | Costo del destino (`3.4`) |
| `MONTO` y `SUBTOTAL` | `-6.8` | `6.8` | Valor que sale - valor que entra (`0`) |
| `IGV` | `0.18` | `0.18` | `NULL` |
| `PU` y `PU_OR` | Precio del origen (`4.5`) | Precio del destino (`4.5`) | Precio del destino (`4.5`) |
| `TIPO_SESION` | `30` | `30` | `30` |
| `ESPRODUCTO` | `1` | `1` | `1` |
| `CANCELADO`, `RESTO`, `TURNO`, `ITEM` | `0` | `0` | `0` |
| `NICK` | Usuario que registra | Igual | Igual |

`FECHA`, `NOREG` y `DUAL` van siempre. Las demás quedan en `NULL`, incluidas `PRODUCTO` y `CALCULO`.

### Supuestos por confirmar con el docente

1. Las entradas se registran como `Sobrantes`.
2. Si el costo de origen y destino es distinto, la tercera fila lleva la diferencia. El único ejemplo da 0.
3. Los turnos Tarde y Noche son 1 y 2. El ejemplo solo muestra Mañana = 0.
4. Se conserva Laravel, con la justificación de la sección 3.

## 9. Cómo subir: sin ramas ni Pull Requests

Todos suben directo a `main`, cuando quieran y las veces que quieran:

```bash
php subir.php darikson "Agrega login con clave del sistema anterior"
```

El script sube **solo tus archivos**, trae lo de los demás y, si otro subió primero, reintenta solo. Como nadie comparte archivos, no hay conflictos. Si cambiaste un archivo ajeno, se detiene y te dice cuál.

**Solo para traer lo de los demás**, con tu trabajo ya subido: `git pull --rebase origin main`.

Nunca uses `git push --force` ni `git add .` después de la base. Cada uno sube desde su propia cuenta de GitHub, para que se vea su aporte.

## 10. Cierre

El trabajo es paralelo, pero la comprobación final necesita las cinco partes juntas:

1. Todos suben su parte y avisan.
2. Zahir trae todo, ejecuta `php artisan test` y prueba la demostración en memoria.
3. Andrea repite la demostración con Firebird sobre la copia.
4. Si algo falla, lo corrige el dueño del archivo y vuelve a subir.
5. Zahir envía el enlace al docente.

**Para abrirlo en un celular de la misma red:** `php artisan serve --host=0.0.0.0` y entrar a `http://IP_DE_LA_PC:8000`.

**Si falta tiempo,** prioricen: login, salida, traslado, entrada y reporte.

**Revisión final:**

- [ ] Un usuario `ADMIN` real entra con su clave del sistema anterior.
- [ ] `ALMACEN` ve movimientos, traslados y almacenes, pero no el reporte.
- [ ] Una salida y una entrada hechas desde un celular cambian el stock.
- [ ] Un traslado entre `20801` y `20802` resta en uno y suma en el otro.
- [ ] Las filas guardadas en Firebird coinciden con los Excel.
- [ ] Ya no queda ningún archivo con la palabra `PROVISIONAL`.
- [ ] `php artisan test` pasa completo.
- [ ] El repositorio no contiene `.env` ni `STORE.FDB`, y el docente puede abrirlo.
- [ ] Cada integrante puede explicar su parte, la arquitectura y el recorrido de un traslado.
