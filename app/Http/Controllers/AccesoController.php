<?php

namespace App\Http\Controllers;

use App\Servicios\AccesoServicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccesoController extends Controller
{
    public function formulario(Request $request): View|RedirectResponse
    {
        return $request->session()->has('rol') ? redirect('/') : view('acceso.login');
    }

    public function entrar(Request $request, AccesoServicio $acceso): RedirectResponse
    {
        $datos = $request->validate([
            'nick' => ['required', 'string', 'max:32'],
            'clave' => ['required', 'string', 'max:72'],
        ], [
            'nick.required' => 'Escribe tu usuario.',
            'nick.*' => 'Usuario o clave incorrectos.',
            'clave.required' => 'Escribe tu clave.',
            'clave.*' => 'Usuario o clave incorrectos.',
        ]);

        $usuario = $acceso->entrar($datos['nick'], $datos['clave']);

        if ($usuario === null) {
            return $this->rechazar($request, 'Usuario o clave incorrectos.');
        }
        if (! $acceso->puedeUsarLaWeb($usuario['rol'])) {
            return $this->rechazar($request, 'Tu usuario no tiene acceso al sistema web.');
        }

        // Cambia el identificador de sesión para que no sirva uno robado antes de entrar.
        $request->session()->regenerate();
        $request->session()->put($usuario);

        return redirect()->intended('/');
    }

    public function salir(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function rechazar(Request $request, string $mensaje): RedirectResponse
    {
        return redirect('/login')->withInput($request->only('nick'))->withErrors(['nick' => $mensaje]);
    }
}
