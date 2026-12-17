# Arquitectura del inventario web de Market Campo Verde

## 1. Contexto

Market Campo Verde usa un sistema de escritorio sobre una base Firebird 3. El cliente necesita un sistema web que trabaje **sobre la misma base**, con estas condiciones:

- Entrar con el mismo usuario y clave de `FBUSERSV4`, cifrada con el algoritmo propio de `cifrado.pas` (no bcrypt).
- Registrar entradas, salidas y traslados desde celular o tablet.
- Generar filas en `REGISTRO` iguales a las del sistema anterior (`salidas.xlsx` y `traslados.xlsx`), para no alterar los reportes gerenciales.
- Funcionar en un servidor modesto: una versión anterior en Laravel fue lenta en hosting barato.

## 2. Opciones evaluadas

| Opción | A favor | En contra | ¿Sirve aquí? |
|---|---|---|---|
| **MVC** | Simple; Laravel ya lo trae | Sola, la lógica termina en los controladores y es difícil de probar | Sí, solo para la parte web |
| **MVP** | Pantallas muy fáciles de probar | Pensada para escritorio o móvil; en web añade una clase por pantalla | No |
| **Microservicios** | Cada servicio crece por separado | Varios despliegues y transacciones repartidas. Un traslado debe guardarse completo o no guardarse | No |
| **Por capas** | Separa pantalla, reglas y datos; un solo despliegue; fácil de mantener y probar | Exige respetar los límites entre capas | **Sí** |

El sistema es pequeño, lo usa un solo negocio y todas sus operaciones escriben en una sola base. Microservicios agregaría red, despliegues y transacciones distribuidas sin ningún beneficio. MVP no encaja con páginas web. MVC solo resuelve la presentación.

## 3. Decisión

**Monolito por capas, con MVC en la capa web y el patrón Repositorio para los datos.**

```mermaid
flowchart TB
    subgraph P["1. Presentación (MVC)"]
        V["Vistas Blade + JavaScript"]
        C["Controladores y Requests"]
        M["Middleware VerificarRol"]
    end
    subgraph A["2. Aplicación"]
        S["AccesoServicio · MovimientoServicio · TrasladoServicio"]
    end
    subgraph D["3. Dominio (PHP puro)"]
        CL["CifradoLegacy"]
        AR["ArmadorMovimiento · ArmadorTraslado"]
    end
    K["Contratos (interfaces)<br/>UsuarioRepositorio · ProductoRepositorio<br/>AlmacenRepositorio · RegistroRepositorio"]
    subgraph I["4. Infraestructura"]
        FB["Repositorios Firebird (PDO)"]
        ME["Repositorios en memoria (pruebas)"]
    end
    DB[("Firebird 3<br/>FBUSERSV4 · CUENTAS · REGISTRO")]

    V --> C
    M --> C
    C --> S
    S --> CL
    S --> AR
    S --> K
    FB -. implementa .-> K
    ME -. implementa .-> K
    FB --> DB
```

| Capa | Carpeta | Responsabilidad |
|---|---|---|
| Presentación | `routes/`, `app/Http/`, `resources/views/`, `public/` | Recibir la petición, validar el formato y responder. Sin reglas de negocio |
| Aplicación | `app/Servicios/` | Coordinar cada operación dentro de una transacción |
| Dominio | `app/Dominio/` | Cifrado y armado de filas de `REGISTRO`. No depende de Laravel |
| Contratos | `app/Contratos/` | Interfaces con las que los servicios piden datos |
| Infraestructura | `app/Infraestructura/` | SQL contra Firebird, o datos en memoria para pruebas |

**Patrones usados:** Repositorio, Inyección de dependencias (`AppServiceProvider` elige Firebird o memoria según `INVENTARIO_DATOS`), Capa de servicios y Middleware para roles.

### Recorrido de un traslado

1. El navegador envía `POST /datos/traslados` con token CSRF.
2. `VerificarRol` comprueba que el rol sea `ADMIN` o `ALMACEN`.
3. `TrasladoRequest` valida el formato; `TrasladoController` llama a `TrasladoServicio` con el `nick` de la sesión.
4. `TrasladoServicio` abre **una** transacción: lee origen y destino con `porCuenta()` (bloquea las filas), valida el stock y pide a `ArmadorTraslado` las tres filas.
5. `RegistroRepositorio` inserta las filas; el trigger `RECALCULO_R_INSERTAR` recalcula el stock en `CUENTAS`.
6. Si algo falla, se deshace todo. Si no, responde `201` con `dual` y `filas`.

## 4. Cómo responde a lo que pide el cliente

| Necesidad | Cómo la resuelve |
|---|---|
| Clave con algoritmo propio | `CifradoLegacy` cifra lo escrito y lo compara con `hash_equals()`. No se usa bcrypt ni el login de Laravel |
| Registros compatibles | Un solo armador por tipo de documento; las pruebas lo comparan con los Excel columna por columna |
| Traslado completo o nada | Un solo proceso y una sola base permiten una transacción real |
| Un solo stock | La web escribe en la misma base; el trigger recalcula el stock. No hay copias que sincronizar |
| Seguridad por rol | `ADMIN` accede a todo; `ALMACEN` a movimientos, traslados y almacenes; `VENDEDOR` no entra |
| Uso en celular | Pantallas pensadas desde 360 px, sin dependencias externas |

## 5. ¿Por qué se conserva Laravel?

El problema del cliente es la lentitud en hosting barato, no la falta de funciones. Se conserva Laravel como capa web delgada y se le quita peso:

- Sin Eloquent, migraciones, colas ni compilación con Node.
- Sesión y caché en archivos, sin consultas extra a la base.
- Búsquedas limitadas a 100 productos y reportes a 500 filas.
- En producción: `composer install --no-dev --optimize-autoloader`, `php artisan optimize`, OPcache activo y `APP_DEBUG=false`.

Como el dominio no depende de Laravel, si aun así fuera necesario cambiar de framework, el cifrado y el armado de registros se llevan sin cambios.

## 6. Consecuencias

**Positivas**

- Fácil de mantener: cada regla está en un solo lugar.
- Fácil de probar: las pruebas usan repositorios en memoria, sin Firebird.
- Transacciones reales y un único stock.
- Cinco personas trabajaron en paralelo, cada una en sus archivos.

**Negativas y riesgos**

- Hay que respetar los límites entre capas; un controlador con SQL rompe el diseño.
- Necesita la extensión `pdo_firebird`, que muchos hosting compartidos no ofrecen.
- Escala verticalmente (un solo servidor), suficiente para el tamaño del negocio.
- Supuestos por confirmar: entradas como `Sobrantes`, turnos 1 y 2, y diferencia de costos en la tercera fila del traslado.

## 7. Despliegue

```mermaid
flowchart LR
    CEL["Celular / tablet"] -- "HTTP en la red local" --> WEB["PC o VPS<br/>PHP 8.3 + Laravel<br/>pdo_firebird"]
    PC["PC del sistema de escritorio"] --> FB[("Firebird 3<br/>STORE.FDB")]
    WEB -- "puerto 3050, solo red interna" --> FB
```

- **Recomendado:** la misma PC o red local donde está Firebird, o un VPS con acceso privado a la base.
- El puerto de Firebird (3050) **no** se abre a internet.
- Configuración en `.env`: `INVENTARIO_DATOS=firebird`, `FB_DSN`, `FB_USUARIO`, `FB_CLAVE`.
- Para la red local: `php artisan serve --host=0.0.0.0` y entrar a `http://IP_DE_LA_PC:8000`. En producción, Apache o Nginx con PHP-FPM.
