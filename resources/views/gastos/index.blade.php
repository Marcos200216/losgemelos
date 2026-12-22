@extends('layouts.modulo')
@section('modulo', 'Gastos')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.mes { border-left-color: #F58220; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .buscar { display: grid; grid-template-columns: 1fr auto; gap: 6px; margin-bottom: 8px; }
    .buscar .campo, .buscar .pb { min-width: 0; min-height: 44px; padding-top: 6px; padding-bottom: 6px; }
    .buscar input[type="month"] { padding-left: 14px; padding-right: 10px; }
    .prod .acciones { margin-top: 0; margin-bottom: 6px; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .item { display: grid; grid-template-columns: 1fr 48px; gap: 6px; animation: subir .3s ease both; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; min-width: 0; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); transition: box-shadow .15s; }
    .fila:hover { box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila strong { overflow-wrap: anywhere; }
    .fila .monto-fila { font-size: 1rem; font-weight: 800; text-align: right; }
    .borrar { display: grid; place-items: center; min-height: 48px; border: 0; border-radius: 12px; background: #E8503A; color: #fff; cursor: pointer; transition: transform .15s; }
    .borrar:hover { transform: scale(1.06); }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .etq { display: inline-block; justify-self: end; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .renglon { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 2px solid #D6EEFC; }
    .total-gasto { font-size: 1.4rem; font-weight: 800; text-align: right; margin: 10px 0; }
    .marca { display: flex; align-items: center; gap: 10px; min-height: 44px; font-weight: 700; }
    .marca input { width: 22px; height: 22px; }
    .marca[hidden], #grupo-nueva[hidden] { display: none; }
    .paginas { margin: 8px 0 0; }
    @media (min-width: 700px) {
        .buscar { grid-template-columns: 1fr 150px 240px auto; }
    }
      @media (max-width: 699px) {
        .buscar { grid-template-columns: repeat(12, minmax(0, 1fr)); }
        .buscar .campo, .buscar .pb { width: 100%; padding-left: 12px; padding-right: 8px; }
        .buscar .texto { grid-column: 1 / span 8; grid-row: 1; }
        .buscar .pb { grid-column: 9 / span 4; grid-row: 1; }
        .buscar select { grid-column: 1 / span 5; grid-row: 2; }
        .buscar input[type="month"] { grid-column: 6 / span 7; grid-row: 2; }
        .paginas { padding-bottom: 68px; }
    }
</style>
@endpush

@section('contenido')
@php
    $crc = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $reabrir = $errors->any() && old('description') !== null;
    $metodos = ['efectivo' => 'Efectivo', 'sinpe' => 'SINPE', 'transferencia' => 'Transferencia', 'tarjeta' => 'Tarjeta'];
    $escribio = (bool) old('new_category');
@endphp

<div class="prod">
    <div class="toasts">
        @if (session('success'))<div class="toast ok">✓ {{ session('success') }}</div>@endif
                @if (session('error'))<div class="toast ok" style="background:#E8503A;color:#fff">{{ session('error') }}</div>@endif
    </div>

    <div class="resumen">
        <div class="dato"><small>Gastado hoy</small><strong>{{ $crc($totalHoy) }}</strong></div>
        <div class="dato mes"><small>Gastado este mes</small><strong>{{ $crc($totalMes) }}</strong></div>
    </div>

    <form class="buscar" method="GET" action="{{ route('expenses.index') }}">
        <input class="campo texto" type="search" name="q" value="{{ $buscar }}" placeholder="Buscar gasto">
        <select class="campo" name="categoria" onchange="this.form.submit()">
            <option value="0">Todas</option>
            @foreach ($categorias as $c)
                <option value="{{ $c->id }}" @selected($categoria === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <input class="campo" type="month" name="mes" value="{{ $mes }}" onchange="this.form.submit()">
        <button class="pb pb-nar">Buscar</button>
    </form>

    <div class="acciones acciones-solo">
        <button type="button" class="pb pb-nar pb-fab" id="nuevo">+ Nuevo gasto</button>
    </div>

    <div class="lista">
        @forelse ($gastos as $g)
            <div class="item">
                <button type="button" class="fila" data-ver="hoja-ver-{{ $g->id }}">
                    <strong>{{ $g->description }}</strong>
                    <span class="monto-fila">{{ $crc($g->amount) }}</span>
                    <small>{{ $g->spent_at->format('d/m/Y') }} · {{ $metodos[$g->method] }}</small>
                    <span class="etq">{{ $g->category->name }}</span>
                </button>
                <button type="button" class="borrar" aria-label="Borrar gasto" title="Borrar"
                    data-borrar="{{ route('expenses.destroy', $g) }}" data-nombre="{{ $g->description }} · {{ $crc($g->amount) }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg>
                </button>
            </div>
        @empty
            <div class="vacio"><h3>No hay gastos para mostrar</h3></div>
        @endforelse
    </div>

    <div class="paginas"></div>
</div>

@foreach ($gastos as $g)
    <div class="hoja-wrap" id="hoja-ver-{{ $g->id }}" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>Detalle de gasto</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                <div class="renglon"><strong>{{ $g->description }}</strong><span class="etq">{{ $g->category->name }}</span></div>
                <p>
                    Fecha: {{ $g->spent_at->format('d/m/Y') }}<br>
                    Pago: {{ $metodos[$g->method] }}{{ $g->from_cash ? ' (salió de la caja)' : '' }}<br>
                    Registró: {{ $g->user->name }}
                    @if ($g->note)<br>Nota: {{ $g->note }}@endif
                </p>
                <div class="total-gasto">{{ $crc($g->amount) }}</div>
            </div>
        </div>
    </div>
@endforeach

<div class="hoja-wrap" id="hoja-gasto" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" method="POST" action="{{ route('expenses.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="hoja-cab"><h2>Nuevo gasto</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($reabrir)
                <div class="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
            <div class="campo-grupo"><label>Fecha</label><input class="campo" type="date" name="spent_at" value="{{ old('spent_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
            <div class="campo-grupo"><label>Categoría</label><select class="campo" name="expense_category_id" id="categoria" required>
                <option value="">Elija una categoría</option>
                @foreach ($categorias as $c)
                    <option value="{{ $c->id }}" @selected(old('expense_category_id') == $c->id)>{{ $c->name }}</option>
                @endforeach
                <option value="nueva" @selected($escribio)>+ Escribir otra</option>
            </select></div>
            <div class="campo-grupo" id="grupo-nueva"><label>Nueva categoría</label><input class="campo" name="new_category" maxlength="60" value="{{ old('new_category') }}"></div>
            <div class="campo-grupo"><label>¿En qué se gastó?</label><input class="campo" name="description" maxlength="150" value="{{ old('description') }}" required></div>
            <div class="campo-grupo"><label>Monto ₡</label><input class="campo" type="number" name="amount" min="1" step="1" inputmode="numeric" value="{{ old('amount') }}" required></div>
            <div class="campo-grupo"><label>Forma de pago</label><select class="campo" name="method" id="metodo">
                @foreach ($metodos as $clave => $nombre)
                    <option value="{{ $clave }}" @selected(old('method') === $clave)>{{ $nombre }}</option>
                @endforeach
            </select></div>
            <label class="marca" id="grupo-caja"><input type="checkbox" name="from_cash" value="1" @checked(old('from_cash'))> Salió de la caja</label>
            <div class="campo-grupo"><label>Nota (opcional)</label><input class="campo" name="note" maxlength="255" value="{{ old('note') }}"></div>
        </div>
        <div class="hoja-pie"><button class="pb pb-nar">Guardar gasto</button></div>
    </form>
</div>

<div class="hoja-wrap" id="hoja-borrar" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" method="POST">
        @csrf
        @method('DELETE')
        <div class="hoja-cab"><h2>¿Borrar gasto?</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            <p><strong id="nombre-borrar"></strong></p>
            <p>Se borrará para siempre y no se puede recuperar.</p>
        </div>
        <div class="hoja-pie">
            <button type="button" class="pb" data-cerrar>Cancelar</button>
            <button class="pb pb-cor">Sí, borrar</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const REABRIR = @json($reabrir);
    const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const hg = $('#hoja-gasto'), hb = $('#hoja-borrar'), cat = $('#categoria'), metodo = $('#metodo');
    const nueva = $('[name="new_category"]');

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));
    const abrir = (h) => { h.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => h.classList.add('abierta'), 20); };
    const cerrar = (h) => {
        h.classList.remove('abierta');
        if (!$('.hoja-wrap.abierta')) document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    };
    $$('[data-cerrar]').forEach((b) => b.onclick = () => cerrar(b.closest('.hoja-wrap')));

    const otra = () => {
        const es = cat.value === 'nueva';
        $('#grupo-nueva').hidden = !es;
        nueva.disabled = !es;
        nueva.required = es;
    };
    const caja = () => $('#grupo-caja').hidden = metodo.value !== 'efectivo';
    cat.onchange = otra;
    metodo.onchange = caja;
    otra();
    caja();

    $('#nuevo').onclick = () => abrir(hg);
    $$('[data-ver]').forEach((b) => b.onclick = () => abrir(document.getElementById(b.dataset.ver)));
    $$('[data-borrar]').forEach((b) => b.onclick = () => {
        $('form', hb).action = b.dataset.borrar;
        $('#nombre-borrar').textContent = b.dataset.nombre;
        abrir(hb);
    });

    $$('.hoja-wrap form').forEach((f) => f.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        if (f.contains(cat) && cat.value === 'nueva') cat.disabled = true;
        $('button:not([type="button"]):not(.cerrar)', f).disabled = true;
    });

    if (REABRIR) abrir(hg);

    const lista = $('.lista');
    const ajustar = () => {
        for (let el = lista.parentElement; el && el !== document.documentElement; el = el.parentElement) {
            el.style.paddingBottom = el.style.marginBottom = el.style.minHeight = '0';
        }
        lista.style.maxHeight = '';
        const sobra = document.documentElement.scrollHeight - innerHeight;
        if (sobra > 0) lista.style.maxHeight = Math.max(200, lista.offsetHeight - sobra - 8) + 'px';
    };
    addEventListener('resize', ajustar);
    addEventListener('load', ajustar);
    ajustar();
})();
</script>
@endpush