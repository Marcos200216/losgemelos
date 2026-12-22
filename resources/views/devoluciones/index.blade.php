@extends('layouts.modulo')
@section('modulo', 'Devoluciones')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.coral { border-left-color: #E8503A; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .filtros { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
    .filtros .pb { min-height: 44px; text-decoration: none; }
    .filtros .campo { width: auto; min-height: 44px; }
    .buscar { display: flex; margin-bottom: 6px; }
    .buscar .campo { flex: 1; min-width: 0; min-height: 44px; }
    .prod .acciones { margin-top: 0; margin-bottom: 6px; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); animation: subir .3s ease both; }
    .fila:hover { box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila[hidden] { display: none; }
    .fila strong, .fila small { overflow-wrap: anywhere; }
    .monto-fila { font-weight: 800; text-align: right; }
    .etq { justify-self: end; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .renglon { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 2px solid #D6EEFC; }
    .ventas-lista { display: grid; gap: 6px; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    @media (max-width: 699px) { .lista { padding-bottom: 68px; } }
</style>
@endpush

@section('contenido')
@php
    $crc = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $ayer = $today->copy()->subDay();
    $reabrir = $errors->any() ? old('sale_id') : '';
@endphp

<div class="prod" id="devoluciones" data-reabrir="{{ $reabrir }}">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
        @if ($errors->any())<div class="toast err">{{ $errors->first() }}</div>@endif
    </div>

    <div class="resumen">
        <div class="dato"><small>Devoluciones del {{ $day->format('d/m') }}</small><strong>{{ $returns->count() }}</strong></div>
        <div class="dato coral"><small>Total devuelto</small><strong>{{ $crc($total) }}</strong></div>
    </div>

    <form class="filtros" method="GET" action="{{ route('returns.index') }}">
        <a class="pb {{ $day->isSameDay($today) ? 'pb-nar' : 'pb-borde' }}" href="{{ route('returns.index') }}">Hoy</a>
        <a class="pb {{ $day->isSameDay($ayer) ? 'pb-nar' : 'pb-borde' }}" href="{{ route('returns.index', ['fecha' => $ayer->toDateString()]) }}">Ayer</a>
        <input class="campo" type="date" name="fecha" value="{{ $day->toDateString() }}" max="{{ $today->toDateString() }}" onchange="this.form.submit()" aria-label="Otra fecha">
    </form>

    <div class="buscar">
        <input class="campo" type="search" id="buscar" style="padding-left:16px" placeholder="Buscar devolución" autocomplete="off" aria-label="Buscar">
    </div>

    @if ($session)
        <div class="acciones acciones-solo">
            <button type="button" class="pb pb-nar pb-fab" data-abrir="hoja-ventas">+ Nueva devolución</button>
        </div>
    @else
        <p class="nota">Abre la caja para hacer devoluciones.</p>
    @endif

    <div class="lista">
        @forelse ($returns as $r)
            <button type="button" class="fila" data-abrir="hoja-ver-{{ $r->id }}"
                data-busca="{{ $r->sale->number }} {{ $r->reason }} {{ $r->sale->client?->name }} {{ $r->items->map(fn ($i) => $i->saleItem->product_name)->implode(' ') }}">
                <strong>Venta #{{ $r->sale->number }} · {{ $r->created_at->format('g:i a') }}</strong>
                <span class="monto-fila">−{{ $crc($r->amount) }}</span>
                <small>{{ $r->reason }} · {{ $r->user->name }}</small>
                <span class="etq">{{ $r->cash_refund > 0 ? 'Efectivo ' . $crc($r->cash_refund) : 'Rebajado de deuda' }}</span>
            </button>
        @empty
            <div class="vacio"><h3>No hay devoluciones</h3></div>
        @endforelse
        <p class="nota" id="sin" hidden>No hay coincidencias.</p>
    </div>
</div>

@foreach ($returns as $r)
    <div class="hoja-wrap" id="hoja-ver-{{ $r->id }}" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>Venta #{{ $r->sale->number }}</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                <p>{{ $r->created_at->format('d/m/Y g:i a') }}<br>Devolvió: {{ $r->user->name }}@if ($r->sale->client)<br>Cliente: {{ $r->sale->client->name }}@endif</p>
                @foreach ($r->items as $i)
                    <div class="renglon"><span>{{ $i->quantity }} × {{ $i->saleItem->product_name }} ({{ $i->saleItem->variant_name }})</span><strong>{{ $crc($i->amount) }}</strong></div>
                @endforeach
                <div class="renglon"><span>Total devuelto</span><strong>{{ $crc($r->amount) }}</strong></div>
                <div class="renglon"><span>Efectivo entregado</span><strong>{{ $crc($r->cash_refund) }}</strong></div>
                <div class="renglon"><span>Volvió al inventario</span><strong>{{ $r->restock ? 'Sí' : 'No' }}</strong></div>
                <p>Motivo: {{ $r->reason }}</p>
            </div>
        </div>
    </div>
@endforeach

@if ($session)
    <div class="hoja-wrap" id="hoja-ventas" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>Elige la venta</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                <div class="ventas-lista">
                    @forelse ($sales as $s)
                        <button type="button" class="fila" data-abrir="hoja-dev-{{ $s->id }}">
                            <strong>#{{ $s->number }} · {{ $s->sold_at->format('g:i a') }}</strong>
                            <span class="monto-fila">{{ $crc($s->total) }}</span>
                            <small>{{ $s->items->pluck('product_name')->implode(', ') }}{{ $s->client ? ' · ' . $s->client->name : '' }}</small>
                        </button>
                    @empty
                        <p class="nota">No hay ventas para devolver en esta caja.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @foreach ($sales as $s)
        @php $ya = $s->returns->flatMap->items; @endphp
        <div class="hoja-wrap" id="hoja-dev-{{ $s->id }}" hidden>
            <div class="hoja-fondo" data-cerrar></div>
            <form class="hoja" method="POST" action="{{ route('returns.store', $s) }}">
                @csrf
                <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                <input type="hidden" name="sale_id" value="{{ $s->id }}">
                <div class="hoja-cab"><h2>Devolver de #{{ $s->number }}</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
                <div class="hoja-cuerpo">
                    @if ($errors->any() && (string) $reabrir === (string) $s->id)
                        <div class="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                    @endif
                    @foreach ($s->items as $i)
                        @php $queda = (int) $i->quantity - (int) $ya->where('sale_item_id', $i->id)->sum('quantity'); @endphp
                        @if ($queda > 0)
                            <div class="campo-grupo"><label>{{ $i->product_name }} ({{ $i->variant_name }}), máximo {{ $queda }}</label><input class="campo" type="number" name="qty[{{ $i->id }}]" min="0" max="{{ $queda }}" step="1" inputmode="numeric" placeholder="0"></div>
                        @endif
                    @endforeach
                    <div class="campo-grupo"><label>Motivo</label><input class="campo" name="reason" maxlength="200" required></div>
                    <div class="campo-grupo"><label class="sw-label"><input type="checkbox" class="sw-check" name="restock" value="1"><span class="sw-visual"></span>Vuelve al inventario</label></div>
                </div>
                <div class="hoja-pie"><button class="pb pb-nar">Confirmar devolución</button></div>
            </form>
        </div>
    @endforeach
@endif
@endsection

@push('scripts')
<script>
(() => {
    const $$ = (s) => [...document.querySelectorAll(s)];

    const abrir = (h) => {
        if (!h) return;
        h.hidden = false;
        document.documentElement.classList.add('sin-scroll');
        setTimeout(() => h.classList.add('abierta'), 20);
    };
    const cerrar = (h) => {
        h.classList.remove('abierta');
        if (!document.querySelector('.hoja-wrap.abierta')) document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    };

    $$('[data-abrir]').forEach((b) => b.onclick = () => {
        const actual = b.closest('.hoja-wrap');
        if (actual) cerrar(actual);
        abrir(document.getElementById(b.dataset.abrir));
    });
    $$('[data-cerrar]').forEach((b) => b.onclick = () => cerrar(b.closest('.hoja-wrap')));
    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 7000));

    $$('form.hoja').forEach((f) => f.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        if (e.submitter) e.submitter.disabled = true;
    });

    const lista = document.querySelector('.lista');
    const ajustar = () => {
        for (let el = lista.parentElement; el && el !== document.documentElement; el = el.parentElement) {
            el.style.paddingBottom = el.style.marginBottom = el.style.minHeight = '0';
        }
        lista.style.maxHeight = '';
        const sobra = document.documentElement.scrollHeight - innerHeight;
        if (sobra > 0) lista.style.maxHeight = Math.max(200, lista.offsetHeight - sobra - 8) + 'px';
    };

    const plano = (s) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    document.getElementById('buscar').oninput = (e) => {
        const palabras = plano(e.target.value).split(/\s+/).filter(Boolean);
        const filas = $$('.lista .fila');
        let hay = 0;
        filas.forEach((f) => {
            f.hidden = !palabras.every((p) => plano(f.dataset.busca).includes(p));
            if (!f.hidden) hay++;
        });
        document.getElementById('sin').hidden = hay > 0 || !filas.length;
    };

    const reabrir = document.getElementById('devoluciones').dataset.reabrir;
    if (reabrir) abrir(document.getElementById('hoja-dev-' + reabrir));

    addEventListener('resize', ajustar);
    addEventListener('load', ajustar);
    ajustar();
})();
</script>
@endpush