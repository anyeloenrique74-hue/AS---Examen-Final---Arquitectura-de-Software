{{-- No usa layouts.app: debe abrir aunque falle la sesión o la base. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} | Market Campo Verde</title>
    <style>
        body { margin: 0; padding: clamp(2rem, 15vh, 8rem) 1.25rem; font: 1rem/1.5 system-ui, sans-serif; color: #1d2430; background: #fff; }
        main { max-width: 30rem; margin: 0 auto; }
        h1 { margin: 0 0 .5rem; font-size: 1.5rem; line-height: 1.2; }
        a { display: inline-block; margin-top: .75rem; padding: .7rem 1.25rem; border-radius: 6px; background: #1f6f54; color: #fff; font-weight: 600; text-decoration: none; }
        a:focus-visible { outline: 3px solid #6bb89b; outline-offset: 2px; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $titulo }}</h1>
        <p>{{ $texto }}</p>
        <a href="{{ url($enlace ?? '/') }}">{{ $boton ?? 'Ir al inicio' }}</a>
    </main>
</body>
</html>
