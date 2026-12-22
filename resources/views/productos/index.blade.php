@extends('layouts.modulo')

@section('modulo', 'Productos')

@push('estilos')
<style>
    .prod, .hoja-wrap {
        --az: #0B4F8A; --cel: #D6EEFC; --celf: #3BB0F0; --nar: #F58220;
        --amar: #FFC400; --ver: #7AB317; --cor: #E8503A; --tx: #1B2A38;
        --borde: #cfe3f3;
    }
    .prod [hidden], .hoja-wrap [hidden] { display: none !important; }
    .prod { max-width: 1180px; margin: 0 auto; padding: 18px 16px 110px; color: var(--tx); }
    html.sin-scroll { overflow: hidden; }

    /* ---------- Botones ---------- */
    .pb {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        min-height: 48px; padding: 0 20px; border: 0; border-radius: 14px;
        font: inherit; font-weight: 800; font-size: 1rem; cursor: pointer;
        transition: transform .12s, box-shadow .2s, background .2s;
        -webkit-tap-highlight-color: transparent; white-space: nowrap;
    }
    .pb:active { transform: scale(.97); }
    .pb[disabled] { opacity: .6; cursor: default; }
    .pb svg { width: 20px; height: 20px; flex: none; }
    .pb-nar { background: var(--nar); color: var(--tx); box-shadow: 0 6px 16px rgba(245, 130, 32, .35); }
    .pb-nar:hover { box-shadow: 0 9px 22px rgba(245, 130, 32, .5); transform: translateY(-1px); }
    .pb-borde { background: #fff; color: var(--az); border: 2px solid var(--az); }
    .pb-borde:hover { background: var(--cel); }
    .pb-cor { background: #fff; color: var(--cor); border: 2px solid var(--cor); }
    .pb-cor:hover { background: #fdecea; }
    .pb-cor.armado { background: var(--cor); color: #fff; animation: latido .45s; }
    @keyframes latido { 0% { transform: scale(1); } 40% { transform: scale(1.06); } 100% { transform: scale(1); } }

    /* ---------- Avisos ---------- */
    .toasts { position: fixed; top: 68px; left: 50%; transform: translateX(-50%); z-index: 300;
        display: flex; flex-direction: column; gap: 8px; width: min(92vw, 440px); pointer-events: none; }
    .toast { padding: 14px 18px; border-radius: 14px; font-weight: 800; color: #fff;
        box-shadow: 0 10px 28px rgba(27, 42, 56, .25); animation: toastIn .35s cubic-bezier(.2, .9, .3, 1.2); }
    .toast.ok { background: var(--ver); color: var(--tx); }
    .toast.err { background: var(--cor); }
    .toast.sale { opacity: 0; transform: translateY(-10px); transition: all .3s; }
    @keyframes toastIn { from { opacity: 0; transform: translateY(-16px) scale(.96); } to { opacity: 1; transform: none; } }

    /* ---------- Pestañas ---------- */
    .tabs { position: relative; display: grid; grid-template-columns: 1fr 1fr; max-width: 440px;
        margin: 0 auto 18px; background: #fff; border-radius: 18px; padding: 5px;
        box-shadow: 0 4px 16px rgba(11, 79, 138, .12); }
    .tab-indicador { position: absolute; top: 5px; bottom: 5px; left: 5px; width: calc(50% - 5px);
        border-radius: 13px; background: var(--az); box-shadow: 0 4px 12px rgba(11, 79, 138, .35);
        transition: transform .35s cubic-bezier(.3, .9, .3, 1); }
    .tabs[data-activa="categorias"] .tab-indicador { transform: translateX(100%); }
    .tab { position: relative; z-index: 1; min-height: 46px; border: 0; background: transparent;
        font: inherit; font-weight: 800; font-size: 1rem; color: var(--az); border-radius: 13px;
        cursor: pointer; transition: color .25s; display: flex; align-items: center; justify-content: center; gap: 8px; }
    .tab[aria-selected="true"] { color: #fff; }
    .tab .n { min-width: 24px; padding: 1px 8px; border-radius: 999px; font-size: .8rem;
        background: rgba(11, 79, 138, .12); transition: background .25s; }
    .tab[aria-selected="true"] .n { background: rgba(255, 255, 255, .25); }

    .panel { animation: aparece .3s ease; }
    @keyframes aparece { from { opacity: 0; } to { opacity: 1; } }

    /* ---------- Barra de acciones ---------- */
    .acciones { display: flex; gap: 12px; align-items: center; margin-bottom: 14px; }
    .buscar { flex: 1; position: relative; }
    .buscar input { width: 100%; min-height: 50px; padding: 0 16px 0 46px; border: 2px solid transparent;
        border-radius: 16px; background: #fff; font: inherit; font-weight: 700; color: var(--tx);
        box-shadow: 0 3px 12px rgba(11, 79, 138, .1); transition: border-color .2s, box-shadow .2s; }
    .buscar input:focus { outline: 0; border-color: var(--celf); box-shadow: 0 0 0 4px rgba(59, 176, 240, .25); }
    .buscar svg { position: absolute; left: 14px; top: 50%; width: 22px; height: 22px; margin-top: -11px; color: var(--az); }
    .acciones-solo { justify-content: flex-end; }

    .chips { display: flex; gap: 8px; overflow-x: auto; padding: 4px 2px 12px; margin-bottom: 4px;
        scrollbar-width: none; -webkit-overflow-scrolling: touch; }
    .chips::-webkit-scrollbar { display: none; }
    .chip { flex: none; display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0 16px;
        border: 2px solid transparent; border-radius: 999px; background: #fff; color: var(--az);
        font: inherit; font-weight: 800; cursor: pointer; box-shadow: 0 2px 8px rgba(11, 79, 138, .1);
        transition: all .2s; }
    .chip img { width: 24px; height: 24px; }
    .chip:hover { border-color: var(--celf); }
    .chip.activo { background: var(--az); color: #fff; transform: translateY(-1px); }

    /* ---------- Tarjetas de productos ---------- */
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 14px; }
    .tarjeta, .fila-cat { position: relative; background: #fff; border-radius: 22px;
        box-shadow: 0 4px 16px rgba(11, 79, 138, .1); border-left: 6px solid var(--c, #0B4F8A);
        transition: transform .2s, box-shadow .2s;
        animation: sube .45s backwards; animation-delay: calc(min(var(--i, 0), 10) * 40ms); }
    .tarjeta[hidden] { display: none !important; }
    .tarjeta:hover, .fila-cat:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(11, 79, 138, .18); }
    @keyframes sube { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
    .tarjeta.inactiva, .fila-cat.inactiva { border-left-color: #b8c4cf; }
    .tarjeta.inactiva .icono, .fila-cat.inactiva .icono { filter: grayscale(1); opacity: .6; }
    .tarjeta.inactiva .info, .fila-cat.inactiva .info { opacity: .6; }

    .tarjeta-cuerpo, .fila-cuerpo { display: flex; align-items: center; gap: 14px; width: 100%;
        min-height: 92px; padding: 14px 80px 14px 14px; border: 0; background: transparent;
        font: inherit; color: inherit; text-align: left; cursor: pointer; border-radius: 22px;
        -webkit-tap-highlight-color: transparent; }
    .tarjeta-cuerpo:active, .fila-cuerpo:active { transform: scale(.985); }
    .tarjeta-cuerpo:focus-visible, .fila-cuerpo:focus-visible { outline: 3px solid var(--celf); outline-offset: -3px; }
    .icono { flex: none; width: 64px; height: 64px; border-radius: 18px; display: grid; place-items: center;
        background: #eef6fc; background: color-mix(in srgb, var(--c, #0B4F8A) 14%, #fff);
        border: 2px dashed color-mix(in srgb, var(--c, #0B4F8A) 35%, #fff); }
    .icono img { width: 44px; height: 44px; object-fit: contain; }
    .info { min-width: 0; display: flex; flex-direction: column; gap: 2px; }
    .info strong { font-size: 1.08rem; line-height: 1.2; overflow-wrap: anywhere; }
    .info small { color: #5b6b79; font-weight: 700; }
    .info .precio { color: var(--az); font-weight: 800; font-size: 1.02rem; }
    .insignia { display: inline-block; width: fit-content; padding: 1px 9px; border-radius: 999px;
        background: #e3e9ee; color: #5b6b79; font-size: .72rem; font-weight: 800; }

    .sw-form { position: absolute; right: 16px; top: 50%; margin-top: -16px; }
    .sw { position: relative; width: 54px; height: 32px; border-radius: 999px; border: 0; padding: 0;
        background: #c5d3de; cursor: pointer; transition: background .25s; flex: none; }
    .sw::after { content: ''; position: absolute; inset: -8px -4px; }
    .sw span { position: absolute; top: 3px; left: 3px; width: 26px; height: 26px; border-radius: 50%;
        background: #fff; box-shadow: 0 2px 6px rgba(0, 0, 0, .25);
        transition: transform .28s cubic-bezier(.3, 1.4, .5, 1); }
    .sw.on { background: var(--ver); }
    .sw.on span { transform: translateX(22px); }
    .sw:focus-visible { outline: 3px solid var(--celf); outline-offset: 2px; }

    .vacio { text-align: center; padding: 40px 16px; background: #fff; border-radius: 24px;
        box-shadow: 0 4px 16px rgba(11, 79, 138, .1); animation: sube .45s backwards; }
    .vacio img { width: 96px; height: 96px; object-fit: contain; margin-bottom: 8px; }
    .vacio h3 { margin: 0 0 6px; font-size: 1.25rem; color: var(--az); }
    .vacio p { margin: 0 0 16px; color: #5b6b79; font-weight: 700; }

    /* ---------- Categorías ---------- */
    .lista-cat { display: grid; gap: 12px; max-width: 760px; margin: 0 auto; }
    .fila-cat { display: flex; align-items: stretch; }
    .fila-cat .orden { display: flex; flex-direction: column; justify-content: center; gap: 4px; padding: 8px 0 8px 8px; }
    .flecha { width: 44px; height: 40px; border: 0; border-radius: 12px; background: var(--cel); color: var(--az);
        display: grid; place-items: center; cursor: pointer; transition: background .15s, transform .1s; }
    .flecha:hover:not([disabled]) { background: var(--celf); color: #fff; }
    .flecha:active:not([disabled]) { transform: scale(.92); }
    .flecha[disabled] { opacity: .3; cursor: default; }
    .flecha svg { width: 20px; height: 20px; }
    .fila-cat .fila-cuerpo { flex: 1; min-width: 0; }

    /* ---------- Hojas (formularios) ---------- */
    .hoja-wrap { position: fixed; inset: 0; z-index: 200; }
    .hoja-fondo { position: absolute; inset: 0; background: rgba(27, 42, 56, .5); opacity: 0; transition: opacity .28s; }
    .hoja { position: absolute; left: 0; right: 0; bottom: 0; max-height: 92vh; max-height: 92dvh;
        display: flex; flex-direction: column; background: #fff; border-radius: 28px 28px 0 0;
        transform: translateY(100%); transition: transform .34s cubic-bezier(.2, .9, .25, 1);
        box-shadow: 0 -12px 44px rgba(0, 0, 0, .25); margin: 0; }
    .hoja-wrap.abierta .hoja-fondo { opacity: 1; }
    .hoja-wrap.abierta .hoja { transform: translateY(0); }
    .hoja-cab { flex: none; position: relative; display: flex; align-items: center; gap: 12px; padding: 20px 18px 12px; }
    .hoja-cab::before { content: ''; position: absolute; top: 8px; left: 50%; width: 44px; height: 5px;
        margin-left: -22px; border-radius: 3px; background: #d5dee6; }
    .hoja-cab h2 { flex: 1; margin: 0; font-size: 1.3rem; color: var(--az); }
    .cerrar { width: 44px; height: 44px; border: 0; border-radius: 14px; background: var(--cel); color: var(--az);
        display: grid; place-items: center; cursor: pointer; transition: background .15s, transform .15s; }
    .cerrar:hover { background: var(--celf); color: #fff; transform: rotate(90deg); }
    .cerrar svg { width: 22px; height: 22px; }
    .hoja-cuerpo { flex: 1; overflow-y: auto; padding: 4px 18px 18px; -webkit-overflow-scrolling: touch; overscroll-behavior: contain; }
    .hoja-pie { flex: none; display: flex; gap: 10px; padding: 12px 18px calc(14px + env(safe-area-inset-bottom));
        border-top: 1px solid #e6eef5; background: #fff; }
    .hoja-pie .pb-nar { flex: 1; }

    @media (min-width: 700px) {
        .hoja { left: 50%; right: auto; width: min(640px, 100%); transform: translate(-50%, 100%); }
        .hoja-wrap.abierta .hoja { transform: translate(-50%, 0); }
    }
    @media (min-width: 1000px) {
        .hoja { top: 0; bottom: 0; left: auto; right: 0; width: 500px; max-height: none;
            border-radius: 28px 0 0 28px; transform: translateX(100%); }
        .hoja-wrap.abierta .hoja { transform: none; }
        .hoja-cab { padding-top: 22px; }
        .hoja-cab::before { display: none; }
    }

    .campo-grupo { margin-top: 16px; }
    .campo-grupo > label, .etiqueta { display: block; margin-bottom: 6px; font-weight: 800; color: var(--az); font-size: .95rem; }
    .campo { width: 100%; min-height: 50px; padding: 0 14px; border: 2px solid var(--borde); border-radius: 14px;
        background: #fff; font: inherit; font-weight: 700; color: var(--tx); transition: border-color .2s, box-shadow .2s; }
    .campo:focus { outline: 0; border-color: var(--celf); box-shadow: 0 0 0 4px rgba(59, 176, 240, .25); }
    select.campo { appearance: auto; }

    .errores { margin: 4px 0 0; padding: 12px 14px; border-radius: 14px; background: #fdecea; color: #a3281a;
        font-weight: 800; animation: sacude .4s; }
    .errores ul { margin: 0; padding-left: 18px; }
    @keyframes sacude { 0%, 100% { transform: none; } 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }

    .iconos { display: grid; grid-template-columns: repeat(auto-fill, minmax(64px, 1fr)); gap: 8px;
        max-height: 212px; overflow-y: auto; padding: 4px; }
    .icono-op { position: relative; display: block; cursor: pointer; }
    .icono-op input { position: absolute; opacity: 0; inset: 0; }
    .icono-op span { display: grid; place-items: center; min-height: 64px; border-radius: 16px; background: #f3f8fc;
        border: 2px solid transparent; transition: all .18s; text-align: center; }
    .icono-op span img { width: 40px; height: 40px; object-fit: contain; }
    .icono-op span em { font-style: normal; font-size: .72rem; font-weight: 800; color: #5b6b79; }
    .icono-op:hover span { background: var(--cel); }
    .icono-op input:checked + span { border-color: var(--celf); background: var(--cel); transform: scale(1.06);
        box-shadow: 0 4px 12px rgba(59, 176, 240, .4); }
    .icono-op input:focus-visible + span { outline: 3px solid var(--az); }
    .nota { margin: 0; color: #5b6b79; font-weight: 700; font-size: .9rem; }

    .colores { display: flex; flex-wrap: wrap; gap: 10px; }
    .color-op { position: relative; cursor: pointer; }
    .color-op input { position: absolute; opacity: 0; inset: 0; }
    .color-op span { display: block; width: 44px; height: 44px; border-radius: 50%; border: 3px solid #fff;
        box-shadow: 0 0 0 2px #d5dee6; transition: transform .2s, box-shadow .2s; }
    .color-op input:checked + span { transform: scale(1.15); box-shadow: 0 0 0 4px var(--tx); }
    .color-op input:focus-visible + span { outline: 3px solid var(--celf); outline-offset: 3px; }

    .var-lista { display: grid; gap: 10px; }
    .var-fila { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 10px; border-radius: 16px;
        background: #f3f8fc; animation: sube .3s; transition: opacity .25s, transform .25s; }
    .var-fila.sale { opacity: 0; transform: translateX(30px); }
    .var-fila .var-nombre { flex: 1 1 180px; min-width: 0; }
    .precio-caja { position: relative; flex: 0 0 132px; }
    .precio-caja span { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-weight: 800; color: var(--az); }
    .precio-caja input { padding-left: 32px; }
    .quitar { flex: 0 0 44px; width: 44px; height: 44px; border: 0; border-radius: 12px; background: #fff; color: var(--cor);
        display: grid; place-items: center; cursor: pointer; transition: background .15s, transform .15s; }
    .quitar:hover { background: var(--cor); color: #fff; }
    .quitar svg { width: 20px; height: 20px; }
    .pill-pronto { flex: 1 0 100%; display: inline-block; width: fit-content; padding: 2px 10px; border-radius: 999px;
        background: var(--amar); color: var(--tx); font-size: .72rem; font-weight: 800; }
    .var-agregar { margin-top: 10px; width: 100%; }

    .campo-grupo > label.sw-label { display: flex; align-items: center; gap: 12px; min-height: 44px; cursor: pointer; font-weight: 800; }
    .sw-check { position: absolute; opacity: 0; }
    .sw-visual { position: relative; flex: none; width: 54px; height: 32px; border-radius: 999px; background: #c5d3de; transition: background .25s; }
    .sw-visual::before { content: ''; position: absolute; top: 3px; left: 3px; width: 26px; height: 26px; border-radius: 50%;
        background: #fff; box-shadow: 0 2px 6px rgba(0, 0, 0, .25); transition: transform .28s cubic-bezier(.3, 1.4, .5, 1); }
    .sw-check:checked + .sw-visual { background: var(--ver); }
    .sw-check:checked + .sw-visual::before { transform: translateX(22px); }
    .sw-check:focus-visible + .sw-visual { outline: 3px solid var(--celf); outline-offset: 2px; }

    @media (max-width: 699px) {
        .prod { padding: 14px 12px 120px; }
        .acciones { flex-wrap: wrap; }
        .pb-fab { position: fixed; right: 16px; bottom: calc(18px + env(safe-area-inset-bottom)); z-index: 60;
            min-height: 58px; padding: 0 24px; border-radius: 999px; box-shadow: 0 10px 26px rgba(245, 130, 32, .55); }
        .grid { grid-template-columns: 1fr; }
    }
    @media (prefers-reduced-motion: reduce) {
        .prod *, .hoja-wrap *, .toasts * { animation: none !important; transition: none !important; }
    }
</style>
@endpush

@section('contenido')
@php
    $crc = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $generico = asset('images/icons/generico.png');
    $urlIcono = fn ($nombre) => asset('images/icons/' . ($nombre ?: 'generico') . '.png');
    $onerror = "this.onerror=null;this.src='" . $generico . "'";

    $viejoForm = (string) old('_form', '');
    $tab = request('tab') === 'categorias' ? 'categorias' : 'productos';
    if (str_starts_with($viejoForm, 'categoria')) { $tab = 'categorias'; }
    if (str_starts_with($viejoForm, 'producto')) { $tab = 'productos'; }
    $erroresUnicos = collect($errors->all())->unique()->values();

    $datosProductos = $productos->mapWithKeys(fn ($p) => [$p->id => [
        'nombre'    => $p->name,
        'categoria' => $p->category_id,
        'icono'     => $p->icon,
        'activo'    => (bool) $p->is_active,
        'variantes' => $p->variants->map(fn ($v) => [
            'id' => $v->id, 'nombre' => $v->name, 'precio' => (int) $v->price,
        ])->values(),
        'accion'    => route('products.update', $p),
        'eliminar'  => route('products.destroy', $p),
    ]])->all();

    $datosCategorias = $categorias->mapWithKeys(fn ($c) => [$c->id => [
        'nombre'    => $c->name,
        'icono'     => $c->icon,
        'color'     => $c->color ?: '#0B4F8A',
        'activo'    => (bool) $c->is_active,
        'productos' => (int) $c->products_count,
        'accion'    => route('categories.update', $c),
        'eliminar'  => route('categories.destroy', $c),
    ]])->all();
@endphp

<div class="prod" id="prod">

    <div class="toasts" aria-live="polite">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
        @if (session('error'))<div class="toast err">{{ session('error') }}</div>@endif
    </div>

    <div class="tabs" data-activa="{{ $tab }}" role="tablist">
        <span class="tab-indicador"></span>
        <button type="button" class="tab" role="tab" data-tab="productos" aria-selected="{{ $tab === 'productos' ? 'true' : 'false' }}">
            Productos <span class="n">{{ $productos->count() }}</span>
        </button>
        <button type="button" class="tab" role="tab" data-tab="categorias" aria-selected="{{ $tab === 'categorias' ? 'true' : 'false' }}">
            Categorías <span class="n">{{ $categorias->count() }}</span>
        </button>
    </div>

    {{-- ===================== PRODUCTOS ===================== --}}
    <section class="panel" data-panel="productos" @if ($tab !== 'productos') hidden @endif>
        <div class="acciones">
            <label class="buscar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input type="search" id="buscar" placeholder="Buscar producto…" autocomplete="off" aria-label="Buscar producto">
            </label>
            <button type="button" class="pb pb-nar pb-fab" data-nuevo-producto>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                Nuevo producto
            </button>
        </div>

        @if ($categorias->isNotEmpty())
            <div class="chips" id="chips">
                <button type="button" class="chip activo" data-cat="todas">Todas</button>
                @foreach ($categorias as $c)
                    <button type="button" class="chip" data-cat="{{ $c->id }}">
                        <img src="{{ $urlIcono($c->icon) }}" alt="" onerror="{{ $onerror }}">
                        {{ $c->name }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($productos->isEmpty())
            <div class="vacio">
                <img src="{{ $urlIcono('productos') }}" alt="" onerror="{{ $onerror }}">
                <h3>Todavía no hay productos</h3>
                <p>Crea el primero para que aparezca en la pantalla de venta.</p>
                <button type="button" class="pb pb-nar" data-nuevo-producto>Nuevo producto</button>
            </div>
        @else
            <div class="grid" id="grid-productos">
                @foreach ($productos as $p)
                    @php
                        $min = (float) $p->variants->min('price');
                        $max = (float) $p->variants->max('price');
                        $rango = $p->variants->isEmpty()
                            ? 'Sin precio'
                            : ($min === $max ? $crc($min) : $crc($min) . ' – ' . $crc($max));
                        $nv = $p->variants->count();
                    @endphp
                    <article class="tarjeta {{ $p->is_active ? '' : 'inactiva' }}"
                             style="--c: {{ $p->category?->color ?: '#0B4F8A' }}; --i: {{ $loop->index }}"
                             data-cat="{{ $p->category_id }}" data-nombre="{{ $p->name }}">
                        <button type="button" class="tarjeta-cuerpo" data-editar-producto="{{ $p->id }}">
                            <span class="icono"><img src="{{ $urlIcono($p->icon) }}" alt="" onerror="{{ $onerror }}"></span>
                            <span class="info">
                                <strong>{{ $p->name }}</strong>
                                <small>{{ $p->category?->name }}</small>
                                <span class="precio">{{ $rango }}</span>
                                <small>{{ $nv }} {{ $nv === 1 ? 'variante' : 'variantes' }}</small>
                                @unless ($p->is_active)<span class="insignia">Inactivo</span>@endunless
                            </span>
                        </button>
                        <form class="sw-form" method="POST" action="{{ route('products.toggle', $p) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="sw {{ $p->is_active ? 'on' : '' }}" role="switch"
                                    aria-checked="{{ $p->is_active ? 'true' : 'false' }}"
                                    aria-label="Activar o desactivar {{ $p->name }}"><span></span></button>
                        </form>
                    </article>
                @endforeach
            </div>
            <div class="vacio" id="sin-resultados" hidden>
                <h3>Sin resultados</h3>
                <p>Prueba con otra palabra o elige otra categoría.</p>
            </div>
        @endif
    </section>

    {{-- ===================== CATEGORÍAS ===================== --}}
    <section class="panel" data-panel="categorias" @if ($tab !== 'categorias') hidden @endif>
        <div class="acciones acciones-solo">
            <button type="button" class="pb pb-nar pb-fab" data-nueva-categoria>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                Nueva categoría
            </button>
        </div>

        @if ($categorias->isEmpty())
            <div class="vacio">
                <img src="{{ $urlIcono('productos') }}" alt="" onerror="{{ $onerror }}">
                <h3>Todavía no hay categorías</h3>
                <p>Las categorías son los botones de arriba en la pantalla de venta (Ceviches, Caldosas, Bebidas…).</p>
                <button type="button" class="pb pb-nar" data-nueva-categoria>Nueva categoría</button>
            </div>
        @else
            <div class="lista-cat">
                @foreach ($categorias as $c)
                    <article class="fila-cat {{ $c->is_active ? '' : 'inactiva' }}"
                             style="--c: {{ $c->color ?: '#0B4F8A' }}; --i: {{ $loop->index }}">
                        <div class="orden">
                            <form method="POST" action="{{ route('categories.move', $c) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" class="flecha" aria-label="Subir {{ $c->name }}" @disabled($loop->first)>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 15l6-6 6 6"/></svg>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('categories.move', $c) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" class="flecha" aria-label="Bajar {{ $c->name }}" @disabled($loop->last)>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                                </button>
                            </form>
                        </div>
                        <button type="button" class="fila-cuerpo" data-editar-categoria="{{ $c->id }}">
                            <span class="icono"><img src="{{ $urlIcono($c->icon) }}" alt="" onerror="{{ $onerror }}"></span>
                            <span class="info">
                                <strong>{{ $c->name }}</strong>
                                <small>{{ $c->products_count }} {{ $c->products_count === 1 ? 'producto' : 'productos' }}</small>
                                @unless ($c->is_active)<span class="insignia">Inactiva</span>@endunless
                            </span>
                        </button>
                        <form class="sw-form" method="POST" action="{{ route('categories.toggle', $c) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="sw {{ $c->is_active ? 'on' : '' }}" role="switch"
                                    aria-checked="{{ $c->is_active ? 'true' : 'false' }}"
                                    aria-label="Activar o desactivar {{ $c->name }}"><span></span></button>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- ===================== HOJA: PRODUCTO ===================== --}}
<div class="hoja-wrap" id="hoja-producto" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" id="form-producto" method="POST" action="{{ route('products.store') }}" data-guardar novalidate>
        @csrf
        <input type="hidden" name="_method" value="PUT" id="pf-metodo" disabled>
        <input type="hidden" name="_form" value="producto-nuevo" id="pf-form">

        <div class="hoja-cab">
            <h2 id="pf-titulo">Nuevo producto</h2>
            <button type="button" class="cerrar" data-cerrar aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div class="hoja-cuerpo">
            @if ($erroresUnicos->isNotEmpty() && str_starts_with($viejoForm, 'producto'))
                <div class="errores" role="alert"><ul>@foreach ($erroresUnicos as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <div class="campo-grupo">
                <label for="pf-nombre">Nombre del producto</label>
                <input class="campo" type="text" name="name" id="pf-nombre" maxlength="120" autocomplete="off" placeholder="Ej: Ceviche">
            </div>

            <div class="campo-grupo">
                <label for="pf-categoria">Categoría</label>
                <select class="campo" name="category_id" id="pf-categoria">
                    <option value="" disabled>Elige una categoría</option>
                    @foreach ($categorias as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}{{ $c->is_active ? '' : ' (inactiva)' }}</option>
                    @endforeach
                </select>
            </div>

            <div class="campo-grupo">
                <span class="etiqueta">Icono</span>
                <div class="iconos" id="pf-iconos"></div>
            </div>

            <div class="campo-grupo">
                <span class="etiqueta">Variantes y precios</span>
                <div class="var-lista" id="pf-variantes"></div>
                <button type="button" class="pb pb-borde var-agregar" id="pf-agregar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    Agregar variante
                </button>
            </div>

            <div class="campo-grupo">
                <label class="sw-label">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" id="pf-activo" class="sw-check">
                    <span class="sw-visual"></span>
                    <span>Activo (se muestra al vender)</span>
                </label>
            </div>
        </div>

        <div class="hoja-pie">
            <button type="submit" form="form-eliminar-producto" class="pb pb-cor" id="pf-eliminar"
                    data-doble-toque data-texto="Eliminar" hidden>Eliminar</button>
            <button type="submit" class="pb pb-nar">Guardar</button>
        </div>
    </form>
</div>
<form id="form-eliminar-producto" method="POST" action="#" hidden>@csrf @method('DELETE')</form>

{{-- ===================== HOJA: CATEGORÍA ===================== --}}
<div class="hoja-wrap" id="hoja-categoria" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" id="form-categoria" method="POST" action="{{ route('categories.store') }}" data-guardar novalidate>
        @csrf
        <input type="hidden" name="_method" value="PUT" id="cf-metodo" disabled>
        <input type="hidden" name="_form" value="categoria-nueva" id="cf-form">

        <div class="hoja-cab">
            <h2 id="cf-titulo">Nueva categoría</h2>
            <button type="button" class="cerrar" data-cerrar aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div class="hoja-cuerpo">
            @if ($erroresUnicos->isNotEmpty() && str_starts_with($viejoForm, 'categoria'))
                <div class="errores" role="alert"><ul>@foreach ($erroresUnicos as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <div class="campo-grupo">
                <label for="cf-nombre">Nombre de la categoría</label>
                <input class="campo" type="text" name="name" id="cf-nombre" maxlength="80" autocomplete="off" placeholder="Ej: Ceviches">
            </div>

            <div class="campo-grupo">
                <span class="etiqueta">Icono</span>
                <div class="iconos" id="cf-iconos"></div>
            </div>

            <div class="campo-grupo">
                <span class="etiqueta">Color</span>
                <div class="colores" id="cf-colores"></div>
            </div>

            <div class="campo-grupo">
                <label class="sw-label">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" id="cf-activo" class="sw-check">
                    <span class="sw-visual"></span>
                    <span>Activa (se muestra al vender)</span>
                </label>
            </div>

            <p class="nota campo-grupo" id="cf-aviso" hidden></p>
        </div>

        <div class="hoja-pie">
            <button type="submit" form="form-eliminar-categoria" class="pb pb-cor" id="cf-eliminar"
                    data-doble-toque data-texto="Eliminar" hidden>Eliminar</button>
            <button type="submit" class="pb pb-nar">Guardar</button>
        </div>
    </form>
</div>
<form id="form-eliminar-categoria" method="POST" action="#" hidden>@csrf @method('DELETE')</form>
@endsection

@push('scripts')
<script>
(function () {
    const DATOS_PRODUCTOS = @json($datosProductos);
    const DATOS_CATEGORIAS = @json($datosCategorias);
    const ICONOS = @json($iconos);
    const URL_ICONOS = @json(asset('images/icons'));
    const URL_CREAR_PRODUCTO = @json(route('products.store'));
    const URL_CREAR_CATEGORIA = @json(route('categories.store'));
    const VIEJO = @json(old());
    const HAY_CATEGORIAS = {{ $categorias->count() > 0 ? 'true' : 'false' }};
    const HAY_PRODUCTOS = {{ $productos->count() > 0 ? 'true' : 'false' }};
    const PALETA = ['#0B4F8A', '#3BB0F0', '#F58220', '#FFC400', '#7AB317', '#E8503A', '#1B2A38', '#14A3A3'];

    const $ = (s, r) => (r || document).querySelector(s);
    const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
    const raiz = document.documentElement;
    const puntero = window.matchMedia('(pointer: fine)').matches;
    const normalizar = (t) => String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();

    /* ---------- Avisos ---------- */
    function programarCierre(t) {
        setTimeout(() => { t.classList.add('sale'); setTimeout(() => t.remove(), 350); }, 3800);
    }
    function avisar(texto, tipo) {
        const t = document.createElement('div');
        t.className = 'toast ' + (tipo || 'err');
        t.textContent = texto;
        $('.toasts').appendChild(t);
        programarCierre(t);
    }
    $$('.toast').forEach(programarCierre);

    /* ---------- Pestañas ---------- */
    function cambiarTab(t) {
        $('.tabs').dataset.activa = t;
        $$('.tab').forEach((b) => b.setAttribute('aria-selected', b.dataset.tab === t ? 'true' : 'false'));
        $$('.panel').forEach((p) => { p.hidden = p.dataset.panel !== t; });
        try { history.replaceState(null, '', '?tab=' + t); } catch (e) {}
    }
    $$('.tab').forEach((b) => b.addEventListener('click', () => cambiarTab(b.dataset.tab)));

    /* ---------- Buscar y filtrar ---------- */
    let catActiva = 'todas';
    function filtrar() {
        const buscador = $('#buscar');
        const q = normalizar(buscador ? buscador.value : '');
        let visibles = 0;
        $$('#grid-productos .tarjeta').forEach((t) => {
            const okCat = catActiva === 'todas' || t.dataset.cat === catActiva;
            const okTxt = !q || normalizar(t.dataset.nombre).includes(q);
            t.hidden = !(okCat && okTxt);
            if (okCat && okTxt) { visibles++; }
        });
        const sin = $('#sin-resultados');
        if (sin) { sin.hidden = visibles > 0 || !HAY_PRODUCTOS; }
    }
    if ($('#buscar')) { $('#buscar').addEventListener('input', filtrar); }
    $$('.chip').forEach((c) => c.addEventListener('click', () => {
        catActiva = c.dataset.cat;
        $$('.chip').forEach((x) => x.classList.toggle('activo', x === c));
        filtrar();
    }));

    /* ---------- Hojas ---------- */
    function abrirHoja(wrap) {
        wrap.hidden = false;
        raiz.classList.add('sin-scroll');
        requestAnimationFrame(() => requestAnimationFrame(() => wrap.classList.add('abierta')));
    }
    function cerrarHoja(wrap) {
        if (!wrap || wrap.hidden) { return; }
        wrap.classList.remove('abierta');
        raiz.classList.remove('sin-scroll');
        setTimeout(() => { if (!wrap.classList.contains('abierta')) { wrap.hidden = true; } }, 320);
    }
    $$('[data-cerrar]').forEach((el) => el.addEventListener('click', () => cerrarHoja(el.closest('.hoja-wrap'))));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { $$('.hoja-wrap').forEach(cerrarHoja); }
    });

    /* ---------- Selector de iconos y colores ---------- */
    function construirIconos(cont) {
        cont.innerHTML = '';
        [''].concat(ICONOS).forEach((nombre) => {
            const l = document.createElement('label');
            l.className = 'icono-op';
            if (nombre) { l.title = nombre; }
            const r = document.createElement('input');
            r.type = 'radio'; r.name = 'icon'; r.value = nombre;
            const s = document.createElement('span');
            const img = document.createElement('img');
            img.alt = ''; img.loading = 'lazy';
            img.src = URL_ICONOS + '/' + (nombre || 'generico') + '.png';
            img.onerror = () => { img.onerror = null; img.src = URL_ICONOS + '/generico.png'; };
            s.appendChild(img);
            if (!nombre) { const em = document.createElement('em'); em.textContent = 'Ninguno'; s.appendChild(em); }
            l.append(r, s);
            cont.appendChild(l);
        });
        if (!ICONOS.length) {
            const p = document.createElement('p');
            p.className = 'nota';
            p.style.gridColumn = '1 / -1';
            p.textContent = 'Aún no hay iconos en public/images/icons. Se usará el genérico.';
            cont.appendChild(p);
        }
    }
    function construirColores(cont) {
        cont.innerHTML = '';
        PALETA.forEach((hex) => {
            const l = document.createElement('label');
            l.className = 'color-op';
            const r = document.createElement('input');
            r.type = 'radio'; r.name = 'color'; r.value = hex;
            r.setAttribute('aria-label', 'Color ' + hex);
            const s = document.createElement('span');
            s.style.background = hex;
            l.append(r, s);
            cont.appendChild(l);
        });
    }
    function marcarRadio(form, nombre, valor) {
        const radios = $$('input[name="' + nombre + '"]', form);
        let hallado = false;
        radios.forEach((r) => {
            r.checked = r.value === (valor || '');
            if (r.checked) { hallado = true; }
        });
        if (!hallado && radios[0]) { radios[0].checked = true; }
    }
    construirIconos($('#pf-iconos'));
    construirIconos($('#cf-iconos'));
    construirColores($('#cf-colores'));

    /* ---------- Botón "Eliminar" de dos toques ---------- */
    function resetDobles() {
        $$('[data-doble-toque]').forEach((b) => {
            b.dataset.listo = '0';
            b.textContent = b.dataset.texto;
            b.classList.remove('armado');
            clearTimeout(b._t);
        });
    }
    $$('[data-doble-toque]').forEach((b) => {
        b.dataset.listo = '0';
        b.addEventListener('click', (e) => {
            if (b.dataset.listo === '1') { return; }
            e.preventDefault();
            b.dataset.listo = '1';
            b.textContent = '¿Seguro? Toca de nuevo';
            b.classList.add('armado');
            b._t = setTimeout(resetDobles, 4000);
        });
    });

    /* ---------- Evitar doble envío ---------- */
    $$('form[data-guardar]').forEach((f) => f.addEventListener('submit', () => {
        const b = f.querySelector('.hoja-pie .pb-nar');
        if (b) { b.disabled = true; b.textContent = 'Guardando…'; }
    }));

    /* ---------- Producto ---------- */
    const fp = $('#form-producto');
    const listaVar = $('#pf-variantes');
    let contVar = 0;

    function filaVariante(v) {
        const i = contVar++;
        const f = document.createElement('div');
        f.className = 'var-fila';
        f.innerHTML =
            '<input type="hidden" name="variants[' + i + '][id]">' +
            '<input class="campo var-nombre" type="text" name="variants[' + i + '][name]" maxlength="120" autocomplete="off" placeholder="Ej: Medio - Pescado" aria-label="Nombre de la variante">' +
            '<div class="precio-caja"><span>₡</span><input class="campo var-precio" type="text" inputmode="numeric" name="variants[' + i + '][price]" maxlength="7" autocomplete="off" placeholder="0" aria-label="Precio"></div>' +
            '<button type="button" class="quitar" aria-label="Quitar variante"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3"/></svg></button>';
        f.querySelector('[name$="[id]"]').value = v.id || '';
        f.querySelector('.var-nombre').value = v.nombre || '';
        f.querySelector('.var-precio').value = v.precio || '';
        if (v.id) {
            const pill = document.createElement('span');
            pill.className = 'pill-pronto';
            pill.textContent = 'Receta · Pronto';
            f.appendChild(pill);
        }
        f.querySelector('.var-precio').addEventListener('input', (e) => {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
        f.querySelector('.quitar').addEventListener('click', () => {
            if ($$('.var-fila', listaVar).length <= 1) {
                f.style.animation = 'sacude .4s';
                setTimeout(() => { f.style.animation = ''; }, 420);
                avisar('Debe quedar al menos una variante.');
                return;
            }
            f.classList.add('sale');
            setTimeout(() => f.remove(), 260);
        });
        return f;
    }

    function desdeViejoProducto(v) {
        const vars = v.variants ? Object.values(v.variants) : [];
        return {
            nombre: v.name || '', categoria: v.category_id || '', icono: v.icon || '',
            activo: v.is_active === '1' || v.is_active === 1 || v.is_active === true,
            variantes: vars.map((x) => ({ id: x.id || '', nombre: x.name || '', precio: x.price || '' })),
        };
    }

    function abrirProducto(id, previo) {
        if (!id && !HAY_CATEGORIAS) {
            avisar('Primero crea una categoría.');
            cambiarTab('categorias');
            abrirCategoria(null);
            return;
        }
        const base = previo || (id ? DATOS_PRODUCTOS[id] : {
            nombre: '', categoria: '', icono: '', activo: true, variantes: [],
        });
        resetDobles();
        fp.action = id ? DATOS_PRODUCTOS[id].accion : URL_CREAR_PRODUCTO;
        $('#pf-metodo').disabled = !id;
        $('#pf-form').value = id ? 'producto-' + id : 'producto-nuevo';
        $('#pf-titulo').textContent = id ? 'Editar producto' : 'Nuevo producto';
        $('#pf-nombre').value = base.nombre;
        $('#pf-categoria').value = base.categoria ? String(base.categoria) : '';
        $('#pf-activo').checked = !!base.activo;
        marcarRadio(fp, 'icon', base.icono);

        listaVar.innerHTML = '';
        const vars = base.variantes && base.variantes.length ? base.variantes : [{ id: '', nombre: '', precio: '' }];
        vars.forEach((v) => listaVar.appendChild(filaVariante(v)));

        const el = $('#pf-eliminar');
        el.hidden = !id;
        if (id) { $('#form-eliminar-producto').action = DATOS_PRODUCTOS[id].eliminar; }

        const b = $('.hoja-pie .pb-nar', fp);
        b.disabled = false; b.textContent = 'Guardar';

        abrirHoja($('#hoja-producto'));
        if (puntero) { setTimeout(() => $('#pf-nombre').focus({ preventScroll: true }), 350); }
    }

    $('#pf-agregar').addEventListener('click', () => {
        if ($$('.var-fila', listaVar).length >= 20) { avisar('Máximo 20 variantes por producto.'); return; }
        const f = filaVariante({});
        listaVar.appendChild(f);
        f.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        if (puntero) { f.querySelector('.var-nombre').focus({ preventScroll: true }); }
    });
    $$('[data-nuevo-producto]').forEach((b) => b.addEventListener('click', () => abrirProducto(null)));
    $$('[data-editar-producto]').forEach((b) => b.addEventListener('click', () => abrirProducto(b.dataset.editarProducto)));

    /* ---------- Categoría ---------- */
    const fc = $('#form-categoria');

    function abrirCategoria(id, previo) {
        const base = previo || (id ? DATOS_CATEGORIAS[id] : { nombre: '', icono: '', color: PALETA[0], activo: true });
        resetDobles();
        fc.action = id ? DATOS_CATEGORIAS[id].accion : URL_CREAR_CATEGORIA;
        $('#cf-metodo').disabled = !id;
        $('#cf-form').value = id ? 'categoria-' + id : 'categoria-nueva';
        $('#cf-titulo').textContent = id ? 'Editar categoría' : 'Nueva categoría';
        $('#cf-nombre').value = base.nombre;
        $('#cf-activo').checked = !!base.activo;
        marcarRadio(fc, 'icon', base.icono);
        marcarRadio(fc, 'color', base.color);

        const cant = id ? DATOS_CATEGORIAS[id].productos : 0;
        const aviso = $('#cf-aviso');
        aviso.hidden = !(id && cant > 0);
        aviso.textContent = 'Esta categoría tiene ' + cant + (cant === 1 ? ' producto' : ' productos') + ': no se puede eliminar, solo desactivar.';

        const el = $('#cf-eliminar');
        el.hidden = !(id && cant === 0);
        if (id) { $('#form-eliminar-categoria').action = DATOS_CATEGORIAS[id].eliminar; }

        const b = $('.hoja-pie .pb-nar', fc);
        b.disabled = false; b.textContent = 'Guardar';

        abrirHoja($('#hoja-categoria'));
        if (puntero) { setTimeout(() => $('#cf-nombre').focus({ preventScroll: true }), 350); }
    }
    $$('[data-nueva-categoria]').forEach((b) => b.addEventListener('click', () => abrirCategoria(null)));
    $$('[data-editar-categoria]').forEach((b) => b.addEventListener('click', () => abrirCategoria(b.dataset.editarCategoria)));

    /* ---------- Si el servidor devolvió errores, reabrir la hoja con lo escrito ---------- */
    if (VIEJO && VIEJO._form) {
        const f = String(VIEJO._form);
        if (f.indexOf('producto-') === 0) {
            const id = f.slice(9);
            const previo = {
                nombre: VIEJO.name || '', categoria: VIEJO.category_id || '', icono: VIEJO.icon || '',
                activo: VIEJO.is_active === '1',
                variantes: (VIEJO.variants ? Object.values(VIEJO.variants) : []).map((x) => ({
                    id: x.id || '', nombre: x.name || '', precio: x.price || '',
                })),
            };
            if (id === 'nuevo') { abrirProducto(null, previo); }
            else if (DATOS_PRODUCTOS[id]) { abrirProducto(id, previo); }
        } else if (f.indexOf('categoria-') === 0) {
            const id = f.slice(10);
            const previo = {
                nombre: VIEJO.name || '', icono: VIEJO.icon || '', color: VIEJO.color || PALETA[0],
                activo: VIEJO.is_active === '1',
            };
            if (id === 'nueva') { abrirCategoria(null, previo); }
            else if (DATOS_CATEGORIAS[id]) { abrirCategoria(id, previo); }
        }
    }
})();
</script>
@endpush