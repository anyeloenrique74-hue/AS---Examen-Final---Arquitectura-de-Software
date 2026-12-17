{{-- PROVISIONAL: Nicol lo reemplaza por completo, conservando titulo, contenido y scripts. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Inventario') | Market Campo Verde</title>
</head>
<body>
    <main>@yield('contenido')</main>
    @stack('scripts')
</body>
</html>
