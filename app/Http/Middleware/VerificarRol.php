<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso en las rutas: ->middleware('rol:ADMIN,ALMACEN') */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $sesion = $request->session();

        if (! $sesion->has('nick') || ! $sesion->has('rol')) {
            if ($request->expectsJson() || $request->is('datos/*')) {
                abort(401, 'Tu sesión terminó. Vuelve a iniciar sesión.');
            }

            return redirect()->guest('/login');
        }

        abort_unless(in_array($sesion->get('rol'), $roles, true), 403, 'Tu usuario no tiene permiso para esta opción.');

        $respuesta = $next($request);
        // Evita que el botón "atrás" muestre datos después de cerrar sesión.
        $respuesta->headers->set('Cache-Control', 'no-store, private');

        return $respuesta;
    }
}
