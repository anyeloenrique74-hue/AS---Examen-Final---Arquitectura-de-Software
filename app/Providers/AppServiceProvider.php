<?php

namespace App\Providers;

use App\Contratos\AlmacenRepositorio;
use App\Contratos\ProductoRepositorio;
use App\Contratos\RegistroRepositorio;
use App\Contratos\UsuarioRepositorio;
use App\Infraestructura\Firebird;
use App\Infraestructura\Memoria;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Firebird\Conexion::class);
        $this->app->singleton(
            Memoria\BaseMemoria::class,
            fn () => new Memoria\BaseMemoria(config('inventario.archivo') ?: null),
        );

        $repositorios = config('inventario.datos') === 'firebird'
            ? [
                UsuarioRepositorio::class => Firebird\UsuarioFirebird::class,
                ProductoRepositorio::class => Firebird\ProductoFirebird::class,
                AlmacenRepositorio::class => Firebird\AlmacenFirebird::class,
                RegistroRepositorio::class => Firebird\RegistroFirebird::class,
            ]
            : [
                UsuarioRepositorio::class => Memoria\UsuarioMemoria::class,
                ProductoRepositorio::class => Memoria\ProductoMemoria::class,
                AlmacenRepositorio::class => Memoria\AlmacenMemoria::class,
                RegistroRepositorio::class => Memoria\RegistroMemoria::class,
            ];

        foreach ($repositorios as $contrato => $clase) {
            $this->app->bind($contrato, $clase);
        }
    }
}
