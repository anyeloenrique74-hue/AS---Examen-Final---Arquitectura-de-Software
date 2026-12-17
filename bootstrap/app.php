<?php

use App\Http\Middleware\VerificarRol;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/acceso.php',       // Darikson
            __DIR__.'/../routes/movimientos.php',  // Geraldine
            __DIR__.'/../routes/pantallas.php',    // Nicol
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['rol' => VerificarRol::class]);
        // La clave se compara tal como se escribió, incluso con espacios.
        $middleware->trimStrings(except: ['clave']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('datos/*') || $request->expectsJson(),
        );
        // La clave nunca queda guardada en la sesión cuando falla un formulario.
        $exceptions->dontFlash(['clave']);
    })->create();
