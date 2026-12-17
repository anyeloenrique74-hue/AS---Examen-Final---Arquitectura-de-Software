# Inventario Market Campo Verde

Sistema web de inventario que trabaja sobre la base Firebird del sistema de escritorio de Market Campo Verde. Permite entrar con el mismo usuario y clave del sistema anterior, registrar entradas y salidas, trasladar productos entre almacenes y consultar un reporte de movimientos, generando registros compatibles con los del sistema anterior.

Examen final de Arquitectura de Software, UNAS-FIIS.

## Requisitos

- PHP 8.3 o superior
- Composer
- Git
- Solo para usar la base real: Firebird 3 y la extensión `pdo_firebird` activa en `php.ini`

## Instalación

```bash
git clone https://github.com/anyeloenrique74-hue/AS---Examen-Final---Arquitectura-de-Software.git inventario
cd inventario
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```

Abrir `http://localhost:8000`. Por defecto usa datos de prueba en memoria (`INVENTARIO_DATOS=memoria`), sin Firebird. Para volver a los datos iniciales, borrar `storage/app/memoria.json`.

**Desde un celular de la misma red:** `php artisan serve --host=0.0.0.0` y entrar a `http://IP_DE_LA_PC:8000`.

### Con la base Firebird

1. Trabajar sobre una **copia** de `STORE.FDB`.
2. Ejecutar una sola vez los scripts de `database/firebird/` (ver `docs/BASE_DE_DATOS.md`).
3. En `.env`:

   ```
   INVENTARIO_DATOS=firebird
   FB_DSN="firebird:dbname=localhost:C:/ruta/copia.fdb;charset=UTF8"
   FB_USUARIO=SYSDBA
   FB_CLAVE=tu_clave
   ```

4. Comprobar con `php artisan inventario:verificar`.

### Producción

```bash
composer install --no-dev --optimize-autoloader
php artisan optimize
```

Con OPcache activo y `APP_DEBUG=false`. El puerto de Firebird no debe quedar abierto a internet.

## Pruebas

```bash
php artisan test
```

Comprueban el cifrado, el acceso por roles, el buscador, y que la salida y el traslado del examen generan filas iguales a `docs/legacy/salidas.json` y `docs/legacy/traslados.json`.

## Usuarios de prueba (modo memoria)

| Usuario | Clave | Rol | Acceso |
|---|---|---|---|
| `ADMIN` | `admin1` | `ADMIN` | Todo, incluido el reporte |
| `ALMACEN` | `almacen1` | `ALMACEN` | Entradas y salidas, traslados y almacenes |
| `VENDEDOR` | `vende123` | `VENDEDOR` | No puede entrar |

Con Firebird se usan los usuarios reales de `FBUSERSV4`, con su misma clave.

## Capturas

Las capturas están en [`docs/capturas/`](docs/capturas/):

| Pantalla | Archivo |
|---|---|
| Login | `docs/capturas/login.png` |
| Entradas y salidas | `docs/capturas/movimientos.png` |
| Traslados | `docs/capturas/traslados.png` |
| Almacenes | `docs/capturas/almacenes.png` |
| Reporte de movimientos | `docs/capturas/reporte.png` |
| Vista en celular | `docs/capturas/celular.png` |
| Pruebas en verde | `docs/capturas/pruebas.png` |

## Documentación

- [`docs/ARQUITECTURA.md`](docs/ARQUITECTURA.md): comparación de arquitecturas, decisión, consecuencias y despliegue.
- [`docs/COMPARACION_REGISTROS.md`](docs/COMPARACION_REGISTROS.md): filas del sistema anterior frente a las de la web, columna por columna.
- [`docs/BASE_DE_DATOS.md`](docs/BASE_DE_DATOS.md): tablas, triggers, instalación y scripts de Firebird.
- [`docs/SUSTENTACION.md`](docs/SUSTENTACION.md): guion de la demostración y preguntas frecuentes.
- [`REPARTO.md`](REPARTO.md): guía completa del equipo y reparto del trabajo.

## Aporte de cada integrante

| Integrante | Parte | Principales archivos |
|---|---|---|
| **Darikson** (responsable) | Acceso, roles, consultas y reporte | `CifradoLegacy`, `AccesoServicio`, `VerificarRol`, controladores de acceso, productos, almacenes y reporte |
| **Geraldine** | Entradas, salidas y traslados | `ArmadorMovimiento`, `ArmadorTraslado`, `MovimientoServicio`, `TrasladoServicio` y sus controladores |
| **Andrea** | Base de datos Firebird | Repositorios Firebird, `inventario:verificar`, scripts SQL, `docs/BASE_DE_DATOS.md` |
| **Nicol** | Frontend | Plantilla, pantallas, buscador, CSS y JavaScript |
| **Zahir** | Pruebas, integración y entrega | Pruebas en `tests/`, `README.md`, `ARQUITECTURA.md`, `COMPARACION_REGISTROS.md`, `SUSTENTACION.md` |
