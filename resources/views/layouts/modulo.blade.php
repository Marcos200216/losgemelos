@extends('layouts.app')

@push('estilos')
<style>
    .barra {
        position: sticky; top: 0; z-index: 50;
        display: flex; align-items: center; gap: 12px;
        min-height: 64px; padding: 8px 16px;
        background: linear-gradient(120deg, #083d6b 0%, var(--azul) 45%, #1a78bd 100%);
        color: #fff; border-radius: 0 0 22px 22px;
        box-shadow: 0 6px 20px rgba(11, 79, 138, .3);
    }
    .barra .btn-volver, .barra .menu summary {
        flex: none; display: grid; place-items: center; width: 44px; height: 44px;
        cursor: pointer; -webkit-tap-highlight-color: transparent; transition: background .15s, transform .12s;
    }
    .barra .btn-volver { border-radius: 14px; background: rgba(255, 255, 255, .16); color: #fff; }
    .barra .btn-volver:hover { background: rgba(255, 255, 255, .3); }
    .barra .btn-volver:active, .barra .menu summary:active { transform: scale(.93); }
    .barra .btn-volver svg { width: 24px; height: 24px; }
    .barra .titulo {
        flex: 1; min-width: 0; font-size: 1.3rem; font-weight: 900; line-height: 1.15;
        display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden;
    }

    /* Caja: icono con punto de estado */
    .barra .caja-estado, .barra .caja-estado.abierta, .barra .caja-estado.cerrada {
        position: relative; flex: none; min-height: 44px; padding: 0 16px; gap: 8px;
        border-radius: 14px; background: rgba(255, 255, 255, .16); color: #fff;
    }
    .barra .caja-estado::before {
        content: ''; width: 22px; height: 22px; background: currentColor;
        -webkit-mask: var(--ico) center / contain no-repeat; mask: var(--ico) center / contain no-repeat;
        --ico: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2.1' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 11h14l2 6v3a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-3l2-6zM3 17h18M8 11V8M5 3h7v5H5zM13 14h3'/%3E%3C/svg%3E");
    }
    .barra .caja-estado .punto { order: 2; box-shadow: 0 0 0 3px rgba(255, 255, 255, .25); }

    /* Usuario */
    .barra .menu { position: relative; flex: none; }
    .barra .menu summary {
        list-style: none; border-radius: 50%; background: var(--amarillo); color: var(--texto);
        font-weight: 900; font-size: 1.15rem; border: 3px solid rgba(255, 255, 255, .7);
    }
    .barra .menu summary::-webkit-details-marker { display: none; }
    .barra .menu-caja {
        position: absolute; right: 0; top: 54px; width: 220px; padding: 12px;
        background: #fff; color: var(--texto); border-radius: 18px;
        box-shadow: 0 16px 40px rgba(27, 42, 56, .25); animation: menu-baja .2s ease;
    }
    .barra .menu-caja strong { display: block; overflow-wrap: anywhere; }
    .barra .menu-caja small { display: block; margin-bottom: 10px; color: #5b6b79; font-weight: 700; }
    .barra .btn-salir {
        width: 100%; min-height: 46px; border-radius: 12px; cursor: pointer;
        background: #fff; color: var(--coral); border: 2px solid var(--coral);
        font: inherit; font-weight: 800; transition: background .15s, color .15s;
    }
    .barra .btn-salir:hover { background: var(--coral); color: #fff; }
    @keyframes menu-baja { from { opacity: 0; transform: translateY(-8px); } }

        .barra .caja-estado { cursor: pointer; -webkit-tap-highlight-color: transparent; }
    .barra .globo-caja {
        position: absolute; top: calc(100% + 8px); padding: 10px 16px; border-radius: 14px;
        background: #fff; color: var(--texto); font-weight: 800; white-space: nowrap;
        box-shadow: 0 12px 30px rgba(27, 42, 56, .25); animation: menu-baja .2s ease;
    }

    @media (max-width: 699px) {
        .barra { gap: 8px; padding: 8px 10px; border-radius: 0 0 18px 18px; }
        .barra .titulo { font-size: 1.15rem; }
        .barra .caja-estado, .barra .caja-estado.abierta, .barra .caja-estado.cerrada {
            width: 44px; padding: 0; justify-content: center; font-size: 0; gap: 0;
        }
        .barra .caja-estado .punto { position: absolute; top: 6px; right: 6px; box-shadow: 0 0 0 2px var(--azul); }
    }
    @media (prefers-reduced-motion: reduce) { .barra * { animation: none !important; transition: none !important; } }
</style>
@endpush

@section('encabezado')
    <header class="barra">
        <a href="{{ route('dashboard') }}" class="btn-volver" aria-label="Volver al inicio">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 12H5M11 6l-6 6 6 6"/>
            </svg>
        </a>

        <div class="titulo">@yield('modulo')</div>

        @include('layouts.caja-estado')

        <details class="menu">
            <summary aria-label="Menú de usuario">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</summary>
            <div class="menu-caja">
                <strong>{{ auth()->user()->name }}</strong>
                <small>{{ auth()->user()->role === 'admin' ? 'Administradora' : 'Cajera' }}</small>
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" class="btn-salir">Salir</button>
                </form>
            </div>
        </details>
    </header>
@endsection

@push('scripts')
<script>
(() => {
    const barra = document.querySelector('.barra');
    const caja = barra.querySelector('.caja-estado');
    const globo = document.createElement('div');
    let espera;

    globo.className = 'globo-caja';
    globo.setAttribute('role', 'status');
    globo.hidden = true;
    barra.appendChild(globo);

    if (caja) {
        caja.setAttribute('role', 'button');
        caja.setAttribute('tabindex', '0');

        const mostrar = () => {
            clearTimeout(espera);
            globo.textContent = caja.textContent.trim();
            globo.style.right = Math.max(8, barra.clientWidth - caja.offsetLeft - caja.offsetWidth) + 'px';
            globo.hidden = false;
            espera = setTimeout(() => globo.hidden = true, 2500);
        };

        caja.addEventListener('click', mostrar);
        caja.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); mostrar(); }
        });
    }

    document.addEventListener('click', (e) => {
        barra.querySelectorAll('.menu[open]').forEach((m) => {
            if (! m.contains(e.target)) m.removeAttribute('open');
        });
        if (caja && ! caja.contains(e.target)) globo.hidden = true;
    });
})();
</script>
@endpush