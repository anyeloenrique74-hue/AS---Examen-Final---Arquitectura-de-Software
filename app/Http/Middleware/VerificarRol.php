<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PROVISIONAL: Darikson lo reemplaza por completo.
 * En local entra solo como ADMIN, para que nadie espere al login.
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (app()->environment('local') && ! session()->has('rol')) {
            session(['nick' => 'ADMIN', 'nombre' => 'Modo provisional', 'rol' => 'ADMIN']);
        }
        abort_unless(in_array(session('rol'), $roles, true), 403);

        return $next($request);
    }
}
