@php
    // El número de versión obliga al navegador a descargar el archivo cuando cambia.
    $recurso = fn (string $ruta) => asset($ruta).'?v='.(@filemtime(public_path($ruta)) ?: '1');
    $rol = session('rol');
    $nombre = session('nombre') ?: session('nick');
    // ruta, texto, patrón de la ruta actual, ícono
    $menu = [
        ['/', 'Inicio', '', 'inicio'],
        ['/movimientos', 'Entradas y salidas', 'movimientos', 'movimientos'],
        ['/traslados', 'Traslados', 'traslados', 'traslado'],
        ['/almacenes', 'Almacenes', 'almacenes', 'almacen'],
    ];
    if ($rol === 'ADMIN') {
        $menu[] = ['/reportes/movimientos', 'Reporte', 'reportes/*', 'reporte'];
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="url-base" content="{{ url('/') }}">
    <meta name="theme-color" content="#eaf6fd">
    <title>@yield('titulo', 'Inventario') | Market Campo Verde</title>
    <link rel="stylesheet" href="{{ $recurso('css/inventario.css') }}">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
    {{-- Íconos en línea: se usan con <svg class="icono"><use href="#i-nombre"/></svg>. --}}
    <svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
        <symbol id="i-inicio" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/></symbol>
        <symbol id="i-movimientos" viewBox="0 0 24 24"><path d="M7 20V4"/><path d="M3 8l4-4 4 4"/><path d="M17 4v16"/><path d="M13 16l4 4 4-4"/></symbol>
        <symbol id="i-traslado" viewBox="0 0 24 24"><path d="M4 12h16"/><path d="M14 6l6 6-6 6"/></symbol>
        <symbol id="i-almacen" viewBox="0 0 24 24"><path d="M3 7.5L12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5l9 4.5 9-4.5"/><path d="M12 12v9"/></symbol>
        <symbol id="i-reporte" viewBox="0 0 24 24"><path d="M4 20V11"/><path d="M10 20V5"/><path d="M16 20v-6"/><path d="M3 20h18"/></symbol>
        <symbol id="i-salir" viewBox="0 0 24 24"><path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h11"/></symbol>
        <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
        <symbol id="i-buscar" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></symbol>
        <symbol id="i-mas" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="i-basura" viewBox="0 0 24 24"><path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></symbol>
        <symbol id="i-cerrar" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7"/></symbol>
        <symbol id="i-exito" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/></symbol>
        <symbol id="i-error" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5"/><path d="M12 16.5h.01"/></symbol>
        <symbol id="i-advertencia" viewBox="0 0 24 24"><path d="M12 3.5l9.5 16.5h-19z"/><path d="M12 10v4.5"/><path d="M12 17.5h.01"/></symbol>
        <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><path d="M12 7.5h.01"/></symbol>
        <symbol id="i-limpiar" viewBox="0 0 24 24"><path d="M4 5v5h5"/><path d="M5.6 15a7.5 7.5 0 1 0 1.8-7.8L4 10"/></symbol>
        <symbol id="i-documento" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 12h6M9 16h6"/></symbol>
        <symbol id="i-caja" viewBox="0 0 24 24"><path d="M4 8h16v12H4z"/><path d="M3 4h18v4H3z"/><path d="M10 12h4"/></symbol>
        <symbol id="i-lista" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><path d="M4.5 6h.01M4.5 12h.01M4.5 18h.01"/></symbol>
        <symbol id="i-calendario" viewBox="0 0 24 24"><path d="M4 6h16v14H4z"/><path d="M4 10h16"/><path d="M8 3v4M16 3v4"/></symbol>
    </svg>

    <a class="saltar" href="#contenido">Saltar al contenido</a>

    <header class="cabecera">
        <div class="cabecera__barra">
            <a class="cabecera__marca" href="{{ url('/') }}">
                <span class="cabecera__logo" aria-hidden="true"><svg class="icono"><use href="#i-almacen"/></svg></span>
                <span class="cabecera__textos">
                    <span class="cabecera__nombre">Inventario</span>
                    <span class="cabecera__empresa">Market Campo Verde</span>
                </span>
            </a>

            @if ($rol)
                <button type="button" class="cabecera__abrir" id="menu-boton"
                        aria-expanded="false" aria-controls="menu-principal">
                    <svg class="icono" aria-hidden="true"><use href="#i-menu"/></svg>
                    Menú
                </button>
            @endif
        </div>

        @if ($rol)
            <nav class="menu" id="menu-principal" aria-label="Menú principal">
                <ul class="menu__lista">
                    @foreach ($menu as [$ruta, $texto, $patron, $icono])
                        @php $actual = $patron === '' ? request()->is('/') : request()->is($patron); @endphp
                        <li>
                            <a class="menu__enlace" href="{{ url($ruta) }}" @if ($actual) aria-current="page" @endif>
                                <svg class="icono" aria-hidden="true"><use href="#i-{{ $icono }}"/></svg>
                                {{ $texto }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="menu__usuario">
                    <span class="menu__persona">
                        <span class="menu__inicial" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $nombre, 0, 1)) }}</span>
                        <span class="menu__nombre">
                            {{ $nombre }}
                            <span class="menu__rol">{{ $rol }}</span>
                        </span>
                    </span>
                    <form method="post" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="boton boton--chico">
                            <svg class="icono" aria-hidden="true"><use href="#i-salir"/></svg>
                            Salir
                        </button>
                    </form>
                </div>
            </nav>
        @endif
    </header>

    <main id="contenido" tabindex="-1">
        <noscript>
            <div class="pagina"><p class="aviso aviso--error">Esta página necesita JavaScript activo para registrar y buscar productos.</p></div>
        </noscript>
        @yield('contenido')
    </main>

    <script src="{{ $recurso('js/comun.js') }}"></script>
    @stack('scripts')
</body>
</html>
