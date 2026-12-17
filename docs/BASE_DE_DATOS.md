# Base de datos Firebird

Responsable: **Andrea**. El sistema web usa la **misma base `STORE.FDB`** del sistema de escritorio. No hay copias ni sincronización: el stock es uno solo.

## 1. Motor y conexión

- **Firebird 3.0**. Los textos están guardados en **WIN1252** (comprobado con `SELECT RDB$CHARACTER_SET_NAME FROM RDB$DATABASE`).
- La conexión usa `charset=UTF8` y Firebird convierte los textos (por ejemplo, la `Ñ` de los nombres).
- PHP necesita la extensión **`pdo_firebird`** y la librería cliente **`fbclient.dll`**.

## 2. Tablas que usa el sistema web

### FBUSERSV4 (usuarios)

| Columna | Tipo | Uso |
|---|---|---|
| `NICK` | VARCHAR(32), clave primaria | Usuario. Se busca con `UPPER(NICK) = UPPER(?)` |
| `CATEGORIA` | VARCHAR(24) | Rol: `ADMIN`, `ALMACEN` o `VENDEDOR` |
| `CLAVE` | VARCHAR(18) | Clave **cifrada** con el algoritmo de `cifrado.pas` (no es bcrypt) |
| `NOMBRE` | VARCHAR(32) | Nombre que se muestra |

En la base original solo hay `ADMIN` (SYSDBA) y `VENDEDOR`. El usuario `ALMACEN` lo agrega el script 01.

### CUENTAS (árbol de cuentas: almacenes y productos)

`LINK` es el código de la cuenta y `ULINK` el de su padre.

```
208            Almacenes
 ├─ 20801      Market Campo Verde
 │   ├─ 2080100000005  220 Energy 330ml
 │   └─ 2080100000053  Ajinomen Gallina 50g
 └─ 20802      Almacen Secundario        (script 02)
593109         Mermas
5932           Utilidades Empresa
```

| Columna | En el sistema web |
|---|---|
| `LINK` | `cuenta` del producto o del almacén |
| `ULINK` | `almacen` del producto (la cuenta padre) |
| `PRODUCTO` | `codigo` (código de barras) |
| `DETALLE` | `descripcion` (o `nombre` del almacén) |
| `UNIDAD` | `unidad` (NIU) |
| `PC` / `PU` | `pc` (costo) / `pu` (precio) |
| `CANTIDAD` | `stock`. **Lo calcula el trigger**, nunca se actualiza a mano |

### REGISTRO (movimientos, más de 600 mil filas)

Solo se hacen **INSERT**. Columnas que se pueden insertar:

```
NOREG, FECHA, DETALLE, UNIDAD, PRODUCTO, CALCULO, CANCELADO, RESTO, TURNO, TIPO_SESION, NICK,
CODIGO_VENDEDOR, RESPONSABLE, ULINK, DUAL, CANTIDAD, PC, PV, MONTO, NUMOP, IGV, PU, SUBTOTAL,
PUNTOVENTA, VVUNIT, VVITEM, TIPOAFECTACION, ITEM, TIPOOPERACION, PU_OR, ESPRODUCTO, DNIATIENDE,
DNIMEDICO, PAGOXORDENAR, PAGOXATENDER, RCPNUMOP, REFERENCIA, CODIGOSUNAT, MULTIPLO, PESO, PMAYOR
```

- `FECHADETALLE` y `UNIDADPRODUCTO` son **campos calculados** (`COMPUTED BY`): incluirlos en un INSERT da error. `RegistroFirebird::insertar()` los rechaza con una lista fija de columnas.
- `NOREG` sale del generador **`GENNROREG`**: `SELECT GEN_ID(GENNROREG, 1) FROM RDB$DATABASE`. Nunca `MAX(NOREG) + 1`, porque dos usuarios a la vez obtendrían el mismo número.
- `DUAL` agrupa las filas de un mismo documento (salida, entrada o traslado).
- `TIPO_SESION`: **3** = entradas y salidas de almacén, **30** = traslados, **1** = caja.

## 3. Triggers de REGISTRO (base de datos reactiva)

| Trigger | Momento | Qué hace |
|---|---|---|
| `RECALCULO_R_INSERTAR` | AFTER INSERT | Suma `MONTO` y `CANTIDAD` de todas las filas con ese `ULINK` y los guarda en `CUENTAS`. Si `CANTIDAD` es `NULL`, solo recalcula el monto |
| `RECALCULO_R_ACTUALIZAR` | BEFORE UPDATE | Recalcula al modificar una fila |
| `RECALCULO_R_BORRADO` | BEFORE DELETE | Recalcula al borrar una fila |

Por eso el sistema web **nunca hace `UPDATE CUENTAS`**: inserta en `REGISTRO` y la base recalcula el stock sola. Así los registros del sistema web y del sistema anterior quedan compatibles (requisito d).

## 4. Capa de infraestructura (`app/Infraestructura/Firebird/`)

| Clase | Contrato | Detalle |
|---|---|---|
| `Conexion` | — | Un solo PDO, creado al primer uso con `config('inventario.firebird')`, errores como excepciones. Si no conecta, da un mensaje claro sin mostrar la clave |
| `UsuarioFirebird` | `UsuarioRepositorio` | `UPPER(NICK) = UPPER(?)`; devuelve la clave cifrada tal como está |
| `ProductoFirebird` | `ProductoRepositorio` | Un `CONTAINING` por palabra sobre `DETALLE` o `PRODUCTO`, `SELECT FIRST 100`. `porCuenta()` usa `WITH LOCK` dentro de una transacción |
| `AlmacenFirebird` | `AlmacenRepositorio` | Cuentas con `ULINK = '208'` |
| `RegistroFirebird` | `RegistroRepositorio` | Transacción, generador `GENNROREG`, INSERT con columnas validadas y reporte con `SELECT FIRST 500` |

Todas devuelven las mismas claves y tipos que los repositorios de `app/Infraestructura/Memoria/`. PDO entrega los números como texto, así que se convierten a `int` o `float`.

### Transacciones con pdo_firebird

Con PHP 8.3, si el **autocommit** está activo, `beginTransaction()` no protege los INSERT: cada uno se confirma solo y el `rollBack()` no deshace nada. Se comprobó sobre la copia de `STORE.FDB`. Por eso `Conexion::iniciarTransaccion()` apaga el autocommit antes de abrir la transacción y lo vuelve a encender al terminar. Como `inTransaction()` tampoco es confiable en este driver, `Conexion` usa su propia bandera.

**Resultado comprobado:** una excepción dentro de `enTransaccion()` no deja filas guardadas ni cambia el stock. Un traslado confirmado resta en el origen y suma en el destino solo por el trigger.

## 5. Instalación

1. Instalar **Firebird 3.0** (con el servicio iniciado) y anotar la clave de `SYSDBA`.
2. Hacer una **copia** de `STORE.FDB` y trabajar siempre sobre ella. Nunca sobre la base real del cliente.
3. En el `php.ini` de Laragon, activar `extension=pdo_firebird`. Copiar `fbclient.dll` (de `C:\Program Files\Firebird\Firebird_3_0\`) a la carpeta de PHP y reiniciar Apache. Comprobar con `php -m | findstr -i firebird`.
4. En `.env`:

```env
INVENTARIO_DATOS=firebird
FB_DSN="firebird:dbname=localhost:C:/ruta/copia.fdb;charset=UTF8"
FB_USUARIO=SYSDBA
FB_CLAVE=tu_clave
```

5. Ejecutar los dos scripts **una sola vez** sobre la copia (con `isql` de la carpeta de Firebird):

```bash
isql -user SYSDBA -password TU_CLAVE -i database/firebird/01_usuario_almacen.sql localhost:C:/ruta/copia.fdb
isql -user SYSDBA -password TU_CLAVE -i database/firebird/02_segundo_almacen.sql localhost:C:/ruta/copia.fdb
```

6. Verificar:

```bash
php artisan inventario:verificar
php artisan inventario:verificar --dual=NUMERO   # muestra las filas de un documento
```

## 6. Scripts (`database/firebird/`)

| Script | Qué hace |
|---|---|
| `01_usuario_almacen.sql` | Crea el usuario `ALMACEN` (clave `almacen1`, cifrada como en `cifrado.pas`) con rol `ALMACEN` |
| `02_segundo_almacen.sql` | Crea el almacén `20802` (Almacen Secundario) con tres productos en stock 0, para demostrar los traslados |

## 7. Seguridad

- Toda consulta usa **parámetros** (`?`), nunca texto concatenado.
- `.env` y `STORE.FDB` **no se suben** al repositorio.
- El puerto de Firebird (3050) no debe quedar abierto a internet: el sistema web debe correr en la misma PC, en la red local o en un VPS.
