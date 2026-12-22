@extends('layouts.app')

@section('titulo', 'Sin acceso')

@push('estilos')
<style>
    .error-caja {
        max-width: 480px; margin: 9vh auto; padding: 34px 26px; text-align: center;
        background: var(--blanco); border-radius: 26px; box-shadow: var(--sombra);
    }
    .error-caja .logo { height: 70px; width: auto; margin-bottom: 8px; }
    .error-caja .codigo { font-size: 4rem; font-weight: 900; color: var(--coral); line-height: 1; }
    .error-caja h1 { margin: 10px 0 8px; font-size: 1.5rem; font-weight: 900; color: var(--azul); }
    .error-caja p { margin-bottom: 22px; color: #4B6479; font-weight: 600; }
    .error-caja .acciones { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
</style>
@endpush

@section('contenido')
@php
    $mensaje = $exception->getMessage();
    if ($mensaje === '' || in_array($mensaje, ['Forbidden', 'This action is unauthorized.'], true)) {
        $mensaje = 'No tienes permiso para entrar a esta sección. Si crees que es un error, habla con la administradora.';
    }
@endphp
<div class="contenedor">
    <div class="error-caja">
        <img class="logo" src="{{ asset('images/logo.png') }}" alt="Cevichería Los Gemelos" onerror="this.style.display='none'">
        <div class="codigo">403</div>
        <h1>Sin acceso</h1>
        <p>{{ $mensaje }}</p>
        <div class="acciones">
            <a href="{{ url('/') }}" class="btn btn-naranja">Volver al Inicio</a>
            @auth
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-borde">Salir</button>
                </form>
            @endauth
        </div>
    </div>
</div>
@endsection