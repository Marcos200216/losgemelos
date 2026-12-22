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