@php
    // El número de versión obliga al navegador a descargar el archivo cuando cambia.
    $recurso = fn (string $ruta) => asset($ruta).'?v='.(@filemtime(public_path($ruta)) ?: '1');
    $rol = session('rol');
    $menu = [
        ['/', 'Inicio', ''],
        ['/movimientos', 'Entradas y salidas', 'movimientos'],
        ['/traslados', 'Traslados', 'traslados'],
        ['/almacenes', 'Almacenes', 'almacenes'],
    ];
    if ($rol === 'ADMIN') {
        $menu[] = ['/reportes/movimientos', 'Reporte', 'reportes/*'];
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="url-base" content="{{ url('/') }}">
    <meta name="theme-color" content="#1f6f54">
    <title>@yield('titulo', 'Inventario') | Market Campo Verde</title>
    <link rel="stylesheet" href="{{ $recurso('css/inventario.css') }}">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
    <a class="saltar" href="#contenido">Saltar al contenido</a>

    <header class="cabecera">
        <div class="cabecera__barra">
            <a class="cabecera__marca" href="{{ url('/') }}">
                <span class="cabecera__logo" aria-hidden="true">MCV</span>
                <span>Inventario <span class="cabecera__empresa">Market Campo Verde</span></span>
            </a>

            @if ($rol)
                <button type="button" class="cabecera__abrir" id="menu-boton"
                        aria-expanded="false" aria-controls="menu-principal">Menú</button>
            @endif
        </div>

        @if ($rol)
            <nav class="menu" id="menu-principal" aria-label="Menú principal">
                <ul class="menu__lista">
                    @foreach ($menu as [$ruta, $texto, $patron])
                        @php $actual = $patron === '' ? request()->is('/') : request()->is(ltrim($patron, '/')); @endphp
                        <li>
                            <a class="menu__enlace" href="{{ url($ruta) }}" @if ($actual) aria-current="page" @endif>{{ $texto }}</a>
                        </li>
                    @endforeach
                </ul>

                <div class="menu__usuario">
                    <span class="menu__nombre">
                        {{ session('nombre') ?: session('nick') }}
                        <span class="menu__rol">{{ $rol }}</span>
                    </span>
                    <form method="post" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="boton boton--claro">Salir</button>
                    </form>
                </div>
            </nav>
        @endif
    </header>

    <main id="contenido" tabindex="-1">
        <noscript>
            <p class="aviso aviso--error">Esta página necesita JavaScript activo para registrar y buscar productos.</p>
        </noscript>
        @yield('contenido')
    </main>

    <script src="{{ $recurso('js/comun.js') }}"></script>
    @stack('scripts')
</body>
</html>
