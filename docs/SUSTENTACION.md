# Guion de sustentación

Duración sugerida: 15 minutos. Se demuestra con `INVENTARIO_DATOS=memoria` y, si hay tiempo, se repite con Firebird sobre la copia.

## Preparación (antes de entrar)

1. Borrar `storage/app/memoria.json` para empezar con los datos del examen.
2. Ejecutar `php artisan test` y dejar la terminal abierta con todo en verde.
3. `php artisan serve --host=0.0.0.0` y abrir la web en la PC y en un celular de la misma red.
4. Tener abiertos `docs/ARQUITECTURA.md` y `docs/COMPARACION_REGISTROS.md`.

## Demostración

| Paso | Quién | Qué se muestra | Qué se dice |
|---|---|---|---|
| 1 | Darikson | Problema y arquitectura (`ARQUITECTURA.md`) | Monolito por capas con MVC en la web y Repositorio para los datos. Por qué no microservicios ni MVP, y por qué se conserva Laravel |
| 2 | Darikson | Login con `VENDEDOR` / `vende123`, luego con clave errónea, luego `ALMACEN` / `almacen1` | La clave se cifra con el algoritmo de `cifrado.pas` y se compara con la de `FBUSERSV4`. Solo entran `ADMIN` y `ALMACEN` |
| 3 | Nicol | Menú de `ALMACEN` en el celular: no aparece Reporte. Abrir `/reportes/movimientos` a mano da 403 | Los roles se controlan en el servidor, no solo en el menú |
| 4 | Nicol | Buscador con `ajinomen;PICANTE` en el almacén 20801 | Texto separado por `;`: todas las palabras deben aparecer |
| 5 | Geraldine | Salida del examen: Merma, `POR CONTEO EN PRODUCTOS`, documento `123456`, 4 de `220 Energy 330ml` | Responde `dual` 642952 y 2 filas. El stock baja de 10 a 6 |
| 6 | Geraldine | Traslado del examen: 2 de `Ajinomen Gallina 50g` a `Ajinomen Gallina Picante 50g` | Tres filas en una sola transacción; `DUAL` 642955 |
| 7 | Geraldine | Salida de 11 unidades de `220 Energy 330ml` | 422 con el nombre del producto; no se guarda nada |
| 8 | Nicol | Entrada (`Sobrantes`) desde el celular y ver el stock en Almacenes | El stock sube; lo recalcula el trigger, no la web |
| 9 | Darikson | Reporte de movimientos como `ADMIN` | Aparecen las filas con `NOREG`, `DUAL`, detalle y montos |
| 10 | Zahir | `COMPARACION_REGISTROS.md` y las pruebas en verde | Las filas son iguales a los Excel, columna por columna |
| 11 | Andrea | `php artisan inventario:verificar --dual=642952` sobre la copia de Firebird | Las mismas filas existen en la base real; el trigger movió `CUENTAS.CANTIDAD` |

## Preguntas probables

**1. ¿Por qué eligieron una arquitectura por capas y no microservicios?**
Es un solo negocio, una sola base y pocas pantallas. Un traslado debe guardarse completo o no guardarse; con microservicios sería una transacción repartida entre servicios. Las capas dan orden y facilidad de prueba con un solo despliegue.

**2. ¿Dónde está MVC?**
En la capa de presentación: las rutas y controladores reciben la petición, las vistas Blade muestran los datos y los "modelos" son los servicios y repositorios. Los controladores no tienen reglas ni SQL.

**3. Si Laravel era lento, ¿por qué lo siguen usando?**
La lentitud venía del hosting y de lo que se cargaba, no del framework en sí. Quitamos Eloquent, migraciones, colas y Node; sesión y caché en archivos; búsquedas limitadas; y en producción `optimize` con OPcache. Además, el dominio no depende de Laravel, así que cambiarlo después es posible.

**4. ¿Cómo validan la clave sin bcrypt?**
`CifradoLegacy` reemplaza cada uno de los 79 caracteres por su equivalente, como `cifrado.pas`. Se cifra lo que escribe el usuario y se compara con la clave guardada usando `hash_equals()`. No se cambia la clave, porque el sistema de escritorio dejaría de reconocerla.

**5. ¿Ese cifrado es seguro?**
No: es una sustitución simple y reversible. Lo usamos porque el cliente exige la misma clave del sistema anterior. Lo compensamos con límite de intentos (`throttle:10,1`), sesión regenerada al entrar y un solo mensaje de error. La mejora recomendada es migrar ambos sistemas a un hash moderno a la vez.

**6. ¿Cómo garantizan que los registros sean compatibles?**
Una sola clase arma cada tipo de documento (`ArmadorMovimiento`, `ArmadorTraslado`) y las pruebas comparan el resultado con los Excel, columna por columna, incluidos `NOREG` y `DUAL`.

**7. ¿Quién actualiza el stock?**
Nadie desde la web. El trigger `RECALCULO_R_INSERTAR` suma `CANTIDAD` y `MONTO` de las filas del producto al insertar. Así el sistema anterior y el nuevo siempre ven el mismo stock.

**8. ¿Qué pasa si dos usuarios sacan el mismo producto a la vez?**
La fila del producto se bloquea dentro de la transacción (`WITH LOCK`). Si otro usuario cambia el mismo producto al mismo tiempo, Firebird rechaza la segunda operación y no guarda nada de ella. La pantalla conserva la lista y el usuario vuelve a intentar, ya con el stock actualizado. Así no se descuenta dos veces el mismo stock.

**9. ¿Por qué la tercera fila del traslado tiene `CANTIDAD` NULL y no 0?**
Así está en el Excel. Con NULL el trigger solo recalcula el monto y no toca el stock; esa fila registra la diferencia de valor entre origen y destino.

**10. ¿Por qué no usan `MAX(NOREG) + 1`?**
Dos usuarios a la vez obtendrían el mismo número. El generador `GENNROREG` de Firebird entrega números únicos aunque haya concurrencia.

**11. ¿Qué impide que alguien cambie el precio o el usuario desde el navegador?**
El servidor ignora esos campos: el `nick` sale de la sesión y el costo y el precio se leen de la base. Hay pruebas que envían otro `nick` y otro precio y comprueban que se ignoran.

**12. ¿Cómo prueban sin Firebird?**
Con repositorios en memoria que cumplen los mismos contratos e imitan el trigger y el generador. `AppServiceProvider` elige la implementación según `INVENTARIO_DATOS`. Esto es Inyección de dependencias.

**13. ¿Dónde se despliega?**
En la misma PC o red local donde está Firebird, o en un VPS, porque necesita `pdo_firebird`. El puerto de Firebird no se abre a internet.

**14. ¿Qué supuestos hicieron?**
Las entradas se registran como `Sobrantes`; los turnos Tarde y Noche son 1 y 2; si el costo de origen y destino difiere, la tercera fila del traslado lleva la diferencia. Están documentados para confirmarlos con el cliente.

**15. ¿Cómo trabajaron cinco personas sin conflictos?**
Cada archivo tiene un solo dueño (`duenos.json`). Los contratos se definieron primero y había versiones provisionales, así que nadie esperó a nadie. `subir.php` solo sube los archivos de cada uno.
