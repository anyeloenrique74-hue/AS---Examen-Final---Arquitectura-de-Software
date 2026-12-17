# Inventario Market Campo Verde

Sistema web de inventario que trabaja sobre la misma base de datos Firebird del sistema de escritorio que el cliente ya usa.

Examen final de Arquitectura de Software, UNAS-FIIS, diciembre de 2026.

> **Estado:** en desarrollo. La base común está terminada y probada; los módulos se están integrando. El detalle está en [Avance](#avance).

## Qué resuelve

| Requisito del cliente | Solución |
|---|---|
| **a)** Usar el mismo usuario y clave del sistema anterior, con roles | Login contra la tabla `FBUSERSV4` con el cifrado original. `ADMIN` accede a todo; `ALMACEN`, a ajuste de stock, traslados y almacenes |
| **b)** Registrar entradas y salidas desde celular o tablet | Pantallas web adaptables |
| **c)** Transferir productos entre almacenes | Traslados guardados en una sola transacción |
| **d)** Registros compatibles con el sistema anterior | Se escriben en la misma tabla `REGISTRO`, con el mismo formato |

## Arquitectura

Monolito por capas, con MVC en la capa web y el patrón Repositorio para los datos.

```
Presentación      Vistas, controladores y middleware
      ↓
Aplicación        Servicios: cada operación y su transacción
      ↓
Dominio           Cifrado y armado de registros, en PHP puro

Contratos         Interfaces para pedir y guardar datos
      ↑
Infraestructura   Repositorios: Firebird (real) o Memoria (pruebas)
```

- **Por qué por capas:** separa pantallas, reglas y datos con un solo despliegue, y permite probar las reglas sin base de datos.
- **Por qué no microservicios:** un traslado debe guardarse completo o no guardarse, y eso es más simple y seguro en un solo proceso.
- **Por qué seguir con Laravel:** cubre lo que pide el cliente. Para aligerarlo, no usa Eloquent, migraciones, colas ni compilación con Node.

La comparación completa con MVC, MVP y microservicios está en la sección 3 de [REPARTO.md](REPARTO.md).

## Avance

**Hecho:**

- [x] Análisis del enunciado, de los formularios y de los registros del sistema anterior
- [x] Elección y justificación de la arquitectura
- [x] Estructura por capas en Laravel 13 y contratos entre capas
- [x] Repositorios en memoria con datos de prueba, que imitan el recálculo de stock de Firebird
- [x] Especificación de los registros de entradas, salidas y traslados, columna por columna
- [x] Scripts SQL para crear el usuario `ALMACEN` y un segundo almacén
- [x] Pruebas de la base común
- [x] Script `subir.php` para trabajar en paralelo sin conflictos

**En desarrollo:**

- [ ] Login, cifrado, roles y reporte de movimientos
- [ ] Registro de entradas, salidas y traslados
- [ ] Conexión y repositorios de Firebird
- [ ] Pantallas para celular, tablet y computadora
- [ ] Pruebas de cada módulo y documentos de entrega

Mientras tanto, algunos archivos dicen `PROVISIONAL`: permiten avanzar en paralelo y se reemplazan al integrar cada módulo. Por ejemplo, las rutas de movimientos y traslados ya responden, pero todavía no guardan.

## Qué se comprobó

- La especificación da las mismas 5 filas que `salidas.xlsx` y `traslados.xlsx`, salvo `FECHADETALLE` y `UNIDADPRODUCTO`, que las calcula Firebird.
- En una copia de la base real, un traslado entre los almacenes `20801` y `20802` actualizó el stock de ambos mediante el trigger existente.
- El cifrado del sistema anterior es reversible en sus 79 caracteres.

## Instalación

Requisitos: PHP 8.3 o superior, Composer y Git.

```bash
git clone https://github.com/anyeloenrique74-hue/AS---Examen-Final---Arquitectura-de-Software.git inventario
cd inventario
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```

Luego abre `http://localhost:8000`. Funciona con datos de prueba, sin instalar Firebird.

**Usuarios de los datos de prueba** (se usarán al integrar el login):

| Usuario | Clave | Rol |
|---|---|---|
| `ADMIN` | `admin1` | Acceso a todo |
| `ALMACEN` | `almacen1` | Ajuste de stock, traslados y almacenes |

**Para usar la base real**, cuando esté integrado el módulo de Firebird: activar `pdo_firebird` en `php.ini`, poner `INVENTARIO_DATOS=firebird` y los datos de conexión en `.env`, y ejecutar los scripts de `database/firebird/` sobre una copia. La base no se incluye en el repositorio porque contiene datos reales.

**Pruebas:**

```bash
php artisan test
```

## Estructura

```
app/Contratos/          Interfaces de los repositorios
app/Dominio/            Reglas de negocio en PHP puro
app/Http/               Middleware y controladores
app/Infraestructura/    Acceso a datos
database/firebird/      Scripts SQL
docs/legacy/            Material del sistema anterior entregado en el examen
resources/views/        Pantallas
routes/                 Un archivo de rutas por módulo
tests/                  Pruebas automáticas
```

## Equipo

| Integrante | Responsabilidad |
|---|---|
| Darikson (responsable principal) | Laravel: acceso, roles, consultas y reporte |
| Geraldine | Laravel: entradas, salidas y traslados |
| Andrea | Base de datos Firebird |
| Nicol | Frontend |
| Zahir | Pruebas, integración y entrega |

Las reglas de trabajo, los formatos de datos y las tareas de cada integrante están en [REPARTO.md](REPARTO.md).
