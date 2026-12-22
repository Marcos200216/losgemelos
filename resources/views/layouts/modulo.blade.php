@extends('layouts.app')

@push('estilos')
<style>
    .barra {
        position: sticky; top: 0; z-index: 50;
        display: flex; align-items: center; gap: 12px;
        height: 56px; padding: 0 12px;
        background: var(--azul); color: #fff;
        box-shadow: 0 2px 10px rgba(11, 79, 138, .25);
    }
    .barra .btn-inicio {
        display: inline-flex; align-items: center; gap: 8px;
        min-height: 44px; padding: 0 14px; border-radius: 12px;
        background: rgba(255, 255, 255, .15); color: #fff;
        font-weight: 800; text-decoration: none; transition: background .15s;
    }
    .barra .btn-inicio:hover { background: var(--celeste); color: var(--texto); }
    .barra .btn-inicio img { width: 24px; height: 24px; }
    .barra .titulo {
        flex: 1; min-width: 0; font-size: 1.15rem; font-weight: 800;
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .barra .usuario { font-weight: 700; font-size: .9rem; opacity: .95; }
    .barra .btn-salir {
        min-height: 44px; padding: 0 14px; border-radius: 12px;
        background: transparent; color: #fff; border: 2px solid rgba(255, 255, 255, .5);
        font: inherit; font-weight: 800; cursor: pointer; transition: background .15s;
    }
    .barra .btn-salir:hover { background: var(--coral); border-color: var(--coral); }

    @media (max-width: 699px) {
        .barra { gap: 8px; padding: 0 8px; }
        .barra .usuario { display: none; }
    }
</style>
@endpush

@section('encabezado')
    <header class="barra">
        <a href="{{ route('dashboard') }}" class="btn-inicio">
            <img src="{{ asset('images/icons/inicio.png') }}" alt="" onerror="this.style.display='none'">
            Inicio
        </a>

        <div class="titulo">@yield('modulo')</div>

        @include('layouts.caja-estado')

        <span class="usuario">{{ auth()->user()->name }}</span>

        <form method="POST" action="{{ url('/logout') }}">
            @csrf
            <button type="submit" class="btn-salir">Salir</button>
        </form>
    </header>
@endsection