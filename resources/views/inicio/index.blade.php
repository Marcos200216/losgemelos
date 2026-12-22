@extends('layouts.app')

@section('titulo', 'Inicio')

@push('estilos')
<style>
    /* Tamaños que se ajustan solos al alto de la pantalla
       --h: alto del encabezado   --t: alto de los mosaicos   --a: alto de las tarjetas grandes */
    .inicio-pag {
        --h: clamp(84px, calc(9vh + 26px), 112px);
        --t: clamp(100px, calc(28vh - 76px), 120px);
        --a: clamp(80px, calc(20vh - 30px), 108px);
        max-width: 1280px; margin: 0 auto;
        padding: clamp(8px, 1.6vh, 16px) 16px;
    }

    /* Encabezado con logo grande */
    .inicio-cab {
        display: flex; align-items: center; gap: 16px;
        min-height: var(--h); padding: 10px 22px;
        background: var(--blanco); border-radius: 20px;
        box-shadow: var(--sombra);
    }
    .inicio-cab .logo { height: calc(var(--h) - 20px); width: auto; max-width: 260px; object-fit: contain; }
    .inicio-cab .saludo { flex: 1; min-width: 0; }
    .inicio-cab h1 { font-size: 1.6rem; line-height: 1.15; font-weight: 900; color: var(--azul); }
    .inicio-cab .fecha { font-size: 1rem; color: #4B6479; font-weight: 700; }
    .inicio-cab .acciones { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
    .caja-movil { display: none; }

    /* Dos columnas: acciones del día a la izquierda, grupos a la derecha */
    .inicio-grid {
        display: grid; grid-template-columns: minmax(280px, 360px) 1fr;
        gap: 0 clamp(14px, 2vw, 24px); align-items: start;
    }
    .inicio-grid.solo-der { grid-template-columns: 1fr; }

    .grupo-titulo {
        display: flex; align-items: center; gap: 12px;
        margin: clamp(8px, 1.6vh, 16px) 0 8px 2px;
        font-size: .78rem; font-weight: 900; letter-spacing: .09em;
        text-transform: uppercase; color: #3F6285;
    }
    .grupo-titulo::after { content: ''; flex: 1; height: 2px; border-radius: 2px; background: rgba(11, 79, 138, .15); }

    /* Colores suaves y de acento */
    .tono-naranja { background: #FDE3CC; }
    .tono-amarillo { background: #FFF1BF; }
    .tono-celeste { background: #CFEBFC; }
    .tono-lima { background: #E3F2C6; }
    .tono-coral { background: #FBDAD4; }
    .tono-azul { background: #D3E3F2; }
    .acento-naranja { --acento: var(--naranja); }
    .acento-amarillo { --acento: var(--amarillo); }
    .acento-celeste { --acento: var(--celeste); }
    .acento-lima { --acento: var(--lima); }
    .acento-coral { --acento: var(--coral); }
    .acento-azul { --acento: var(--azul); }

    /* Tarjetas grandes (acciones del día) */
    .lista-accion { display: grid; gap: 10px; }
    .accion {
        position: relative; display: flex; align-items: stretch; overflow: hidden;
        height: var(--a); background: var(--blanco);
        border: 2px solid transparent; border-left: 7px solid var(--acento, var(--celeste));
        border-radius: 18px; box-shadow: var(--sombra);
        text-decoration: none; color: var(--texto);
        transition: transform .15s, border-color .15s, background .15s;
        -webkit-tap-highlight-color: transparent;
    }
    .accion-icono {
        flex: 0 0 calc(var(--a) * .95); display: grid; place-items: center;
        border-right: 2px dashed rgba(27, 42, 56, .18);
    }
    .accion-icono img { width: calc(var(--a) * .64); height: calc(var(--a) * .64); object-fit: contain; }
    .accion-texto {
        flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: center;
        gap: 2px; padding: 6px 12px;
    }
    .accion-nombre { font-size: 1.2rem; font-weight: 900; line-height: 1.15; }
    .accion-desc {
        font-size: .85rem; font-weight: 600; color: #4B6479; line-height: 1.25;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }

    /* Mosaicos compactos (grupos): icono grande, poco espacio en blanco */
    .mosaicos { display: grid; gap: 10px; grid-template-columns: repeat(4, 1fr); }
    .mosaico {
        position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center;
        gap: 4px; height: var(--t); padding: 6px 6px;
        background: var(--blanco); border: 2px solid transparent; border-radius: 16px;
        box-shadow: var(--sombra); text-decoration: none; color: var(--texto);
        transition: transform .15s, border-color .15s, background .15s;
        -webkit-tap-highlight-color: transparent;
    }
    .mosaico .icono {
        width: calc(var(--t) * .54); height: calc(var(--t) * .54);
        border-radius: 15px; display: grid; place-items: center; flex-shrink: 0;
    }
    .mosaico .icono img { width: 80%; height: 80%; object-fit: contain; }
    .mosaico .nombre {
        font-weight: 800; font-size: .92rem; text-align: center; line-height: 1.12;
        overflow-wrap: anywhere;
    }

    .accion:active, .mosaico:active { transform: scale(.97); border-color: var(--celeste); }
    .accion:focus-visible, .mosaico:focus-visible { outline: 3px solid var(--celeste); outline-offset: 2px; }
    @media (hover: hover) {
        .accion:hover, .mosaico:hover { transform: translateY(-3px); background: #EAF7FE; border-color: var(--celeste); }
        .accion:hover { border-left-color: var(--acento, var(--celeste)); }
    }
    .accion.pronto, .mosaico.pronto { opacity: .6; pointer-events: none; }
    .insignia {
        position: absolute; top: 6px; right: 6px;
        background: var(--amarillo); color: var(--texto);
        font-size: .62rem; font-weight: 800; padding: 1px 7px; border-radius: 999px;
    }

    /* Tablet vertical y pantallas medianas: se apila; acciones en 2 columnas */
    @media (max-width: 1000px) {
        .inicio-pag {
            --t: clamp(100px, 11vh, 118px);
            --a: clamp(84px, 10vh, 104px);
        }
        .inicio-grid { grid-template-columns: 1fr; }
        .lista-accion { grid-template-columns: repeat(2, 1fr); }
    }

    /* Teléfono: todo muy compacto */
    @media (max-width: 699px) {
        .inicio-pag { --t: 88px; padding: 8px 10px; }

        .inicio-cab { min-height: 0; padding: 8px 10px; gap: 10px; border-radius: 16px; }
        .inicio-cab .logo { height: 52px; max-width: 120px; }
        .inicio-cab h1 { font-size: 1rem; }
        .inicio-cab .fecha { display: none; }
        .inicio-cab .acciones .caja-estado { display: none; }
        .caja-movil { display: block; margin-top: 4px; }
        .caja-movil .caja-estado { min-height: 26px; padding: 0 10px; font-size: .75rem; }
        .inicio-cab .btn { padding: 0 14px; }

        .grupo-titulo { margin: 10px 0 6px 2px; }

        /* Vender ocupa toda la fila; las demás van de 3 en 3 */
        .lista-accion { grid-template-columns: repeat(3, 1fr); gap: 8px; }
        .accion {
            height: var(--t); flex-direction: column;
            border-left: 2px solid transparent; border-top: 6px solid var(--acento, var(--celeste));
        }
        .accion-icono { flex: 0 0 52px; width: 100%; border-right: 0; border-bottom: 2px dashed rgba(27, 42, 56, .18); }
        .accion-icono img { width: 36px; height: 36px; }
        .accion-texto { align-items: center; text-align: center; padding: 4px; }
        .accion-nombre { font-size: .8rem; }
        .accion-desc { display: none; }
        .accion.principal {
            grid-column: 1 / -1; height: 74px; flex-direction: row;
            border-top: 2px solid transparent; border-left: 7px solid var(--acento, var(--celeste));
        }
        .accion.principal .accion-icono { flex: 0 0 76px; width: auto; border-bottom: 0; border-right: 2px dashed rgba(27, 42, 56, .18); }
        .accion.principal .accion-icono img { width: 48px; height: 48px; }
        .accion.principal .accion-texto { align-items: flex-start; text-align: left; padding: 6px 12px; }
        .accion.principal .accion-nombre { font-size: 1.15rem; }
        .accion.principal .accion-desc { display: -webkit-box; font-size: .8rem; }

        /* Mosaicos: 4 por fila */
        .mosaicos { gap: 8px; }
        .mosaico { padding: 5px 2px; gap: 3px; border-radius: 14px; }
        .mosaico .icono { width: 46px; height: 46px; border-radius: 13px; }
        .mosaico .nombre { font-size: .7rem; }
        .insignia { top: 3px; right: 3px; font-size: .55rem; padding: 0 5px; }
    }

    /* Teléfonos muy angostos */
    @media (max-width: 339px) {
        .mosaicos { grid-template-columns: repeat(3, 1fr); }
    }

    /* Celular acostado o pantalla muy baja: permitir scroll sin apretar */
    @media (max-height: 520px) {
        .inicio-pag { --t: 100px; --a: 80px; --h: 84px; }
    }

    /* ---------- Cabecera nueva ---------- */
    .inicio-cab {
        position: relative; z-index: 45; padding: 18px 22px 30px; border-radius: 26px; color: #fff;
        background: linear-gradient(120deg, #083d6b 0%, var(--azul) 45%, #1a78bd 100%);
        box-shadow: 0 10px 28px rgba(11, 79, 138, .3);
    }
    .inicio-cab::after {
        content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 26px; pointer-events: none;
        border-radius: 0 0 26px 26px; opacity: .35;
        background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 26' preserveAspectRatio='none'%3E%3Cpath fill='%233BB0F0' d='M0 14C20 2 40 2 60 14s40 12 60 0V26H0z'/%3E%3C/svg%3E") repeat-x left bottom / 240px 100%;
        animation: mar 9s linear infinite;
    }
    .logo-aro {
        flex: none; width: 78px; height: 78px; border-radius: 50%; background: #fff; display: grid; place-items: center;
        box-shadow: 0 0 0 5px rgba(255, 255, 255, .18);
    }
    .logo-aro img { max-width: 92%; max-height: 92%; object-fit: contain; }
    .inicio-cab h1 { color: #fff; font-size: 1.65rem; }
    .inicio-cab h1 span { color: var(--amarillo); }
    .inicio-cab .fecha { color: rgba(255, 255, 255, .85); }
    .cab-acciones { display: flex; align-items: center; gap: 10px; flex: none; }
    .inicio-cab .caja-estado {
        min-height: 44px; border-radius: 14px; background: rgba(255, 255, 255, .16); color: #fff;
        cursor: pointer; -webkit-tap-highlight-color: transparent;
    }
    .menu { position: relative; }
    .menu summary {
        list-style: none; display: grid; place-items: center; width: 46px; height: 46px; border-radius: 50%;
        background: var(--amarillo); color: var(--texto); border: 3px solid rgba(255, 255, 255, .7);
        font-weight: 900; font-size: 1.15rem; cursor: pointer;
    }
    .menu summary::-webkit-details-marker { display: none; }
    .menu-caja, .globo-caja {
        position: absolute; right: 0; top: calc(100% + 8px); background: #fff; color: var(--texto);
        border-radius: 16px; box-shadow: 0 16px 40px rgba(27, 42, 56, .25);
    }
    .menu-caja { width: 210px; padding: 12px; }
    .menu-caja strong { display: block; margin-bottom: 10px; overflow-wrap: anywhere; }
    .menu-caja .btn { width: 100%; }
    .globo-caja { top: 72px; right: 76px; padding: 10px 16px; font-weight: 800; white-space: nowrap; }
    @media (max-width: 699px) {
        .inicio-cab { gap: 10px; padding: 14px 12px 24px; border-radius: 22px; }
        .logo-aro { width: 56px; height: 56px; box-shadow: 0 0 0 3px rgba(255, 255, 255, .18); }
        .inicio-cab h1 { font-size: 1.1rem; }
        .inicio-cab h1 span { display: block; font-size: 1.3rem; }
        .cab-acciones { gap: 8px; }
        .inicio-cab .caja-estado { position: relative; width: 44px; padding: 0; justify-content: center; font-size: 0; gap: 0; }
        .inicio-cab .caja-estado::before { content: '₡'; font-size: 1.3rem; font-weight: 900; }
        .inicio-cab .caja-estado .punto { position: absolute; top: 6px; right: 6px; }
    }
    @keyframes mar { to { background-position: 240px bottom; } }
    @media (prefers-reduced-motion: reduce) { .inicio-cab::after { animation: none; } }
        /* ---------- Ajuste teléfono ---------- */
    @media (max-width: 699px) {
        .inicio-cab { display: grid; grid-template-columns: auto 1fr auto; gap: 12px 10px; }
        .cab-acciones { display: contents; }
        .inicio-cab .logo-aro { grid-column: 1; grid-row: 1; }
        .inicio-cab .saludo { grid-column: 2; grid-row: 1; }
        .inicio-cab .menu { grid-column: 3; grid-row: 1; }
        .inicio-cab .caja-estado {
            grid-column: 1 / -1; grid-row: 2; width: 100%; min-height: 44px;
            justify-content: center; font-size: .95rem; gap: 8px;
        }
        .inicio-cab .caja-estado::before { content: none; }
        .inicio-cab .caja-estado .punto { position: static; }
        .globo-caja { display: none; }

        .accion:not(.principal) { justify-content: center; align-items: center; gap: 4px; border: 2px solid transparent; border-radius: 14px; }
        .accion:not(.principal) .accion-icono { flex: none; width: 46px; height: 46px; border: 0; border-radius: 13px; }
        .accion:not(.principal) .accion-texto { flex: none; padding: 0 2px; }
        .accion.principal { align-items: center; }
        .accion.principal .accion-icono { flex: 0 0 58px; height: 58px; margin-left: 10px; border: 0; border-radius: 16px; }
    }
        .inicio-cab .caja-estado { display: none !important; }
</style>
@endpush

@section('contenido')
@php
    $usuario = auth()->user();

    // Saludo, nombre y fecha (zona America/Costa_Rica)
    $hora = now()->hour;
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
    $nombre = \Illuminate\Support\Str::of($usuario->name)->before(' ');
    $fecha = ucfirst(now()->locale('es')->translatedFormat('l j \d\e F \d\e Y'));

    // Catálogo: clave => [nombre, icono PNG, color, ruta, descripción (solo las tarjetas grandes)]
    // (si config/modules.php trae el nombre o la ruta, esos tienen prioridad)
    $catalogo = [
        'sell'        => ['Vender',                 'vender',             'naranja',  'sell',              'Toma el pedido y cobra'],
        'cash'        => ['Caja',                   'caja',               'amarillo', 'cash.index',        'Apertura, conteo y cierre'],
        'sales'       => ['Ventas',                 'ventas',             'celeste',  'sales.index',       'Lista de ventas y anulaciones'],
        'returns'     => ['Devoluciones',           'devoluciones',       'coral',    'returns.index',     'Devolución de productos'],
        'clients'     => ['Clientes',               'clientes',           'celeste',  'clients.index'],
        'receivables' => ['Cuentas por cobrar',     'cuentas-por-cobrar', 'lima',     'receivables.index'],
        'payables'    => ['Cuentas por pagar',      'cuentas-por-pagar',  'coral',    'payables.index'],
        'expenses'    => ['Gastos',                 'gastos',             'amarillo', 'expenses.index'],
        'products'    => ['Productos',              'productos',          'lima',     'products.index'],
        'ingredients' => ['Ingredientes y recetas', 'ingredientes',       'lima',     'ingredients.index'],
        'purchases'   => ['Compras',                'compras',            'azul',     'purchases.index'],
        'inventory'   => ['Inventario',             'inventario',         'amarillo', 'inventory.index'],
        'reports'     => ['Reportes',               'reportes',           'celeste',  'reports.index'],
        'payroll'     => ['Planillas',              'planillas',          'azul',     'payroll.index'],
        'settings'    => ['Ajustes',                'ajustes',            'azul',     'settings.index'],
        'users'       => ['Usuarios',               'usuarios',           'coral',    'users.index'],
    ];

    // Grupos en el orden en que se muestran ('Día a día' va a la izquierda)
    $grupos = [
        'Día a día'              => ['sell', 'cash', 'sales', 'returns'],
        'Clientes y dinero'      => ['clients', 'receivables', 'payables', 'expenses'],
        'Productos e inventario' => ['products', 'ingredients', 'purchases', 'inventory'],
        'Administración'         => ['reports', 'payroll', 'settings', 'users'],
    ];

    // Solo los módulos que este usuario puede ver; un grupo vacío no se muestra
    $secciones = [];
    foreach ($grupos as $titulo => $claves) {
        $items = [];
        foreach ($claves as $clave) {
            $permitido = $clave === 'users' ? $usuario->isAdmin() : $usuario->canAccess($clave);
            if (! $permitido) {
                continue;
            }
            [$label, $icono, $tono, $ruta, $desc] = $catalogo[$clave] + [null, null, null, null, null];
            $cfg = config('modules.' . $clave);
            if (is_array($cfg)) {
                $label = $cfg['label'] ?? $label;
                $ruta = $cfg['route'] ?? $ruta;
            } elseif (is_string($cfg)) {
                $label = $cfg;
            }
            $items[] = compact('clave', 'label', 'icono', 'tono', 'ruta', 'desc');
        }
        if ($items) {
            $secciones[$titulo] = $items;
        }
    }

    $izquierda = $secciones['Día a día'] ?? [];
    $derecha = collect($secciones)->except('Día a día')->all();
@endphp

<div class="inicio-pag">
    <header class="inicio-cab">
        <div class="logo-aro">
            <img src="{{ asset('images/logo.png') }}" alt="Cevichería Los Gemelos" onerror="this.parentElement.hidden = true">
        </div>

        <div class="saludo">
            <h1>{{ $saludo }}, <span>{{ $nombre }}</span></h1>
            <p class="fecha">{{ $fecha }}</p>
        </div>

        <div class="cab-acciones">
            @include('layouts.caja-estado')
            <details class="menu">
                <summary aria-label="Menú de usuario">{{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}</summary>
                <div class="menu-caja">
                    <strong>{{ $usuario->name }}</strong>
                    <form method="POST" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-borde">Salir</button>
                    </form>
                </div>
            </details>
        </div>
    </header>

    <div class="inicio-grid {{ $izquierda ? '' : 'solo-der' }}">

        {{-- Izquierda: acciones del día --}}
        @if ($izquierda)
            <section aria-label="Día a día">
                <h2 class="grupo-titulo">Día a día</h2>
                <div class="lista-accion">
                    @foreach ($izquierda as $m)
                        @php $activo = $m['ruta'] && Route::has($m['ruta']); @endphp
                        <a href="{{ $activo ? route($m['ruta']) : '#' }}"
                           class="accion acento-{{ $m['tono'] }} {{ $m['clave'] === 'sell' ? 'principal' : '' }} {{ $activo ? '' : 'pronto' }}"
                           @unless ($activo) aria-disabled="true" tabindex="-1" @endunless>
                            @unless ($activo)<span class="insignia">Pronto</span>@endunless
                            <span class="accion-icono tono-{{ $m['tono'] }}">
                                <img src="{{ asset('images/icons/' . $m['icono'] . '.png') }}" alt=""
                                     onerror="this.onerror=null;this.src='{{ asset('images/icons/generico.png') }}'">
                            </span>
                            <span class="accion-texto">
                                <span class="accion-nombre">{{ $m['label'] }}</span>
                                @if ($m['desc'])<span class="accion-desc">{{ $m['desc'] }}</span>@endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Derecha: grupos con mosaicos --}}
        <div>
            @foreach ($derecha as $titulo => $items)
                <section aria-label="{{ $titulo }}">
                    <h2 class="grupo-titulo">{{ $titulo }}</h2>
                    <div class="mosaicos">
                        @foreach ($items as $m)
                            @php $activo = $m['ruta'] && Route::has($m['ruta']); @endphp
                            <a href="{{ $activo ? route($m['ruta']) : '#' }}"
                               class="mosaico {{ $activo ? '' : 'pronto' }}"
                               @unless ($activo) aria-disabled="true" tabindex="-1" @endunless>
                                @unless ($activo)<span class="insignia">Pronto</span>@endunless
                                <span class="icono tono-{{ $m['tono'] }}">
                                    <img src="{{ asset('images/icons/' . $m['icono'] . '.png') }}" alt=""
                                         onerror="this.onerror=null;this.src='{{ asset('images/icons/generico.png') }}'">
                                </span>
                                <span class="nombre">{{ $m['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const cab = document.querySelector('.inicio-cab');
    const caja = cab.querySelector('.caja-estado');
    const menu = cab.querySelector('.menu');
    const globo = document.createElement('div');
    let espera;

    globo.className = 'globo-caja';
    globo.setAttribute('role', 'status');
    globo.hidden = true;
    cab.appendChild(globo);

    document.addEventListener('click', (e) => {
        if (! menu.contains(e.target)) menu.removeAttribute('open');
        clearTimeout(espera);
        globo.hidden = ! (caja && caja.contains(e.target));
        if (! globo.hidden) {
            globo.textContent = caja.textContent.trim();
            espera = setTimeout(() => globo.hidden = true, 2500);
        }
    });
})();
</script>
@endpush
