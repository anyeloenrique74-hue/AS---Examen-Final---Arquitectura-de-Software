@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
<style>
    .acceso { box-sizing: border-box; width: 100%; max-width: 24rem; margin: clamp(1.5rem, 10vh, 6rem) auto; padding: 0 1rem; color: #1d2430; }
    .acceso *, .acceso *::before { box-sizing: border-box; }
    .acceso h1 { margin: 0 0 .25rem; font-size: 1.6rem; line-height: 1.2; }
    .acceso__ayuda { margin: 0 0 1.5rem; color: #4a5560; line-height: 1.5; }
    .acceso__campo { margin-bottom: 1rem; }
    .acceso label { display: block; margin-bottom: .35rem; font-weight: 600; }
    .acceso input { width: 100%; min-height: 48px; padding: .6rem .75rem; border: 1px solid #7b8790; border-radius: 6px; background: #fff; color: inherit; font: inherit; font-size: 1rem; }
    .acceso input[aria-invalid="true"] { border-color: #b3261e; }
    .acceso button { width: 100%; min-height: 48px; border: 0; border-radius: 6px; background: #1f6f54; color: #fff; font: inherit; font-size: 1rem; font-weight: 600; cursor: pointer; }
    .acceso button:hover { background: #185842; }
    .acceso button:disabled { opacity: .65; cursor: progress; }
    .acceso input:focus-visible, .acceso button:focus-visible { outline: 3px solid #6bb89b; outline-offset: 2px; }
    .acceso__error { margin: 0 0 1rem; padding: .75rem; border: 1px solid #b3261e; border-radius: 6px; background: #fdf0ef; color: #8c1d18; }
</style>

<section class="acceso" aria-labelledby="acceso-titulo">
    <h1 id="acceso-titulo">Market Campo Verde</h1>
    <p class="acceso__ayuda">Entra con el mismo usuario y clave del sistema de escritorio.</p>

    @if ($errors->any())
        <p class="acceso__error" id="acceso-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="post" action="{{ url('/login') }}" id="acceso-formulario">
        @csrf
        <div class="acceso__campo">
            <label for="nick">Usuario</label>
            <input id="nick" name="nick" value="{{ old('nick') }}" maxlength="32" required
                   autocomplete="username" autocapitalize="none" spellcheck="false"
                   @if ($errors->any()) aria-invalid="true" aria-describedby="acceso-error" @endif
                   @if (! old('nick')) autofocus @endif>
        </div>
        <div class="acceso__campo">
            <label for="clave">Clave</label>
            <input id="clave" name="clave" type="password" maxlength="72" required autocomplete="current-password"
                   @if ($errors->any()) aria-invalid="true" aria-describedby="acceso-error" @endif
                   @if (old('nick')) autofocus @endif>
        </div>
        <button type="submit">Entrar</button>
    </form>
</section>
@endsection

@push('scripts')
<script>
    (() => {
        const formulario = document.getElementById('acceso-formulario');
        const boton = formulario.querySelector('button');
        formulario.addEventListener('submit', () => { boton.disabled = true; boton.textContent = 'Entrando…'; });
        // Al volver con el botón "atrás", el formulario queda listo otra vez.
        window.addEventListener('pageshow', () => { boton.disabled = false; boton.textContent = 'Entrar'; });
    })();
</script>
@endpush
