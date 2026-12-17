# Comparación de registros: sistema anterior vs. sistema web

Compara, columna por columna, las filas de `REGISTRO` de los Excel del sistema anterior (`docs/legacy/salidas.json` y `docs/legacy/traslados.json`) con las que genera la web al repetir los mismos documentos con el usuario `SYSDBA`.

**Cómo se comprueba:** `tests/Unit/ArmadorMovimientoTest.php`, `tests/Unit/ArmadorTrasladoTest.php`, `tests/Feature/MovimientoTest.php` y `tests/Feature/TrasladoTest.php`. En memoria el generador empieza en 642951, por eso `NOREG` y `DUAL` también coinciden.

**Reglas de comparación:**

- `""` y `NULL` se consideran iguales: el Excel muestra vacío en ambos casos.
- `FECHADETALLE` y `UNIDADPRODUCTO` no se comparan: son columnas calculadas por Firebird y no se pueden insertar.
- Los números se comparan con 6 decimales, la precisión de la base.

## 1. Salida (Merma)

Documento: `Merma`, detalle `POR CONTEO EN PRODUCTOS`, documento `123456`, fecha `2026-12-16`, turno Mañana, 4 unidades de `220 Energy 330ml` (cuenta `2080100000005`, costo 1.2). El `DUAL` 642952 se pide primero y no se usa en ninguna fila.

| Columna | Excel fila 1 (cuenta) | Web fila 1 | Excel fila 2 (producto) | Web fila 2 | ¿Igual? |
|---|---|---|---|---|---|
| NOREG | 642953 | 642953 | 642954 | 642954 | Sí |
| FECHA | 2026-12-16 | 2026-12-16 | 2026-12-16 | 2026-12-16 | Sí |
| DETALLE | `Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;` | Igual | `Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059` | Igual (cortado a 64 caracteres) | Sí |
| UNIDAD | NIU | NIU | NIU | NIU | Sí |
| PRODUCTO | 7401005914546 | 7401005914546 | 7401005914546 | 7401005914546 | Sí |
| CALCULO | 0 | 0 | 0 | 0 | Sí |
| CANCELADO | 0 | 0 | 0 | 0 | Sí |
| RESTO | NULL | NULL | NULL | NULL | Sí |
| TURNO | 0 | 0 | 0 | 0 | Sí |
| TIPO_SESION | 3 | 3 | 3 | 3 | Sí |
| NICK | SYSDBA | Usuario de la sesión | SYSDBA | Usuario de la sesión | Sí |
| CODIGO_VENDEDOR | SYSDBA | Usuario de la sesión | SYSDBA | Usuario de la sesión | Sí |
| RESPONSABLE | "" | "" | "" | "" | Sí |
| ULINK | 593109 | 593109 | 2080100000005 | 2080100000005 | Sí |
| DUAL | 642952 | 642952 | 642952 | 642952 | Sí |
| CANTIDAD | 4 | 4 | -4 | -4 | Sí |
| PC | 1.2 | 1.2 (de la base) | 1.2 | 1.2 | Sí |
| PV | 1.2 | 1.2 | 1.2 | 1.2 | Sí |
| MONTO | 4.8 | 4.8 | -4.8 | -4.8 | Sí |
| NUMOP | "" | "" | "" | "" | Sí |
| IGV, PU, SUBTOTAL | NULL | NULL | NULL | NULL | Sí |
| PUNTOVENTA, VVUNIT, VVITEM, TIPOAFECTACION, ITEM, TIPOOPERACION, PU_OR, ESPRODUCTO | NULL | NULL | NULL | NULL | Sí |
| DNIATIENDE, DNIMEDICO, RCPNUMOP, REFERENCIA, CODIGOSUNAT | "" | NULL | "" | NULL | Sí ("" = NULL) |
| PAGOXORDENAR, PAGOXATENDER, MULTIPLO, PESO, PMAYOR | NULL | NULL | NULL | NULL | Sí |
| FECHADETALLE | Calculada | La calcula Firebird | Calculada | La calcula Firebird | No se compara |
| UNIDADPRODUCTO | Calculada | La calcula Firebird | Calculada | La calcula Firebird | No se compara |

**Efecto en el stock:** la fila 2 resta 4 al producto (10 → 6) por el trigger `RECALCULO_R_INSERTAR`.

### Entradas y otras salidas

El examen no trae Excel de entradas. Siguen el mismo formato, tomado de registros reales de la base:

| Tipo | Cuenta que lo explica | Cantidad en esa cuenta | Cantidad en el producto | Ejemplo de DETALLE del producto |
|---|---|---|---|---|
| `Merma` | 593109 | + | - | `Stock Merma ...` |
| `Salidas` | 5932 | + | - | `Stock Salidas ...` |
| `Sobrantes` (entrada) | 5932 | - | + | `Stock Sobrantes  -14.00 NIU 072546110314;` |

## 2. Traslado

Documento: 2 unidades de `Ajinomen Gallina 50g` (`2080100000053`) a `Ajinomen Gallina Picante 50g` (`2080100000054`), fecha `2026-12-16`, después de la salida anterior. El `DUAL` es el `NOREG` de la primera fila.

| Columna | Excel 1 (sale) | Excel 2 (entra) | Excel 3 (diferencia) | Web 1 / 2 / 3 | ¿Igual? |
|---|---|---|---|---|---|
| NOREG | 642955 | 642956 | 642957 | 642955 / 642956 / 642957 | Sí |
| FECHA | 2026-12-16 | 2026-12-16 | 2026-12-16 | Igual | Sí |
| DETALLE | `TRASLADO A Ajinomen Gallina Picante 50g` | `TRASLADO DE Ajinomen Gallina 50g` | `Dif. por traslado de productos 2080100000053 a 2080100000054` | Igual | Sí |
| UNIDAD | NIU | NIU | "" | NIU / NIU / NULL | Sí |
| PRODUCTO | "" | "" | "" | NULL / NULL / NULL | Sí ("" = NULL) |
| CALCULO | NULL | NULL | NULL | NULL | Sí |
| CANCELADO | 0 | 0 | 0 | 0 | Sí |
| RESTO | 0 | 0 | 0 | 0 | Sí |
| TURNO | 0 | 0 | 0 | 0 | Sí |
| TIPO_SESION | 30 | 30 | 30 | 30 | Sí |
| NICK | SYSDBA | SYSDBA | SYSDBA | Usuario de la sesión | Sí |
| CODIGO_VENDEDOR | "" | "" | "" | NULL | Sí ("" = NULL) |
| RESPONSABLE, NUMOP | "" | "" | "" | NULL | Sí ("" = NULL) |
| ULINK | 2080100000053 | 2080100000054 | 2080100000054 | Igual | Sí |
| DUAL | 642955 | 642955 | 642955 | 642955 | Sí |
| CANTIDAD | -2 | 2 | **NULL** | -2 / 2 / NULL | Sí |
| PC, PV | 3.4 | 3.4 | 3.4 | 3.4 (de la base) | Sí |
| MONTO | -6.8 | 6.8 | 0 | -6.8 / 6.8 / 0 | Sí |
| SUBTOTAL | -6.8 | 6.8 | 0 | -6.8 / 6.8 / 0 | Sí |
| IGV | 0.18 | 0.18 | NULL | 0.18 / 0.18 / NULL | Sí |
| PU, PU_OR | 4.5 | 4.5 | 4.5 | 4.5 (de la base) | Sí |
| ITEM | 0 | 0 | 0 | 0 | Sí |
| ESPRODUCTO | 1 | 1 | 1 | 1 | Sí |
| Resto de columnas | NULL o "" | NULL o "" | NULL o "" | NULL | Sí |
| FECHADETALLE, UNIDADPRODUCTO | Calculadas | Calculadas | Calculadas | Las calcula Firebird | No se compara |

**Efecto en el stock:** origen 20 → 18 y destino 22 → 24. La tercera fila tiene `CANTIDAD` NULL, así que el trigger solo recalcula el monto y no toca el stock.

## 3. Diferencias aceptadas

| Diferencia | Motivo | ¿Afecta reportes? |
|---|---|---|
| Algunas columnas de texto quedan `NULL` donde el Excel muestra `""` | El Excel no distingue entre vacío y nulo | No |
| `FECHADETALLE` y `UNIDADPRODUCTO` no las escribe la web | Son calculadas; Firebird las llena igual que en el sistema anterior | No |
| `NICK` es el usuario que inicia sesión, no siempre `SYSDBA` | En el Excel registró `SYSDBA`; la comparación se hace con ese mismo usuario | No |
