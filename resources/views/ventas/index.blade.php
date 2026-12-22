@extends('layouts.modulo')
@section('modulo', 'Ventas')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.plata { border-left-color: #7AB317; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .filtros { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
    .filtros .pb { min-height: 44px; }
    .filtros .campo { width: auto; min-height: 44px; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); animation: subir .3s ease both; }
    .fila:hover { box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila .monto-fila { font-weight: 800; text-align: right; }
    .fila.anulada { opacity: .65; }
    .fila.anulada .monto-fila { text-decoration: line-through; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .etq { display: inline-block; justify-self: end; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .etq.roja { background: #fdecea; color: #a3281a; }
    .renglon { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 2px solid #D6EEFC; }
    .campo-grupo + .errores, form[data-anular] .errores { margin-top: 10px; }
    form[data-anular] .pb { width: 100%; margin-top: 14px; }
    .total-venta { font-size: 1.4rem; font-weight: 800; text-align: right; margin: 10px 0; }
</style>
@endpush

@section('contenido')
@php
    $crc = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $metodos = ['cash' => 'Efectivo', 'sinpe' => 'SINPE', 'card' => 'Tarjeta'];
    $forma = fn ($s) => $s->is_credit ? 'Crédito · ' . $s->client?->name : $s->payments->map(fn ($p) => $p->currency === 'USD' ? 'Dólares' : $metodos[$p->method])->unique()->implode(' + ');
    $ayer = $today->copy()->subDay();
@endphp

<div class="prod" id="ventas" data-token="{{ csrf_token() }}">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
        @if ($errors->any())<div class="toast err">{{ $errors->first() }}</div>@endif
    </div>
    <span id="reabrir" data-id="{{ $errors->any() ? old('sale_id') : '' }}" hidden></span>
    @if ($isAdmin)
        <div class="resumen">
            <div class="dato"><small>Ventas del {{ $day->format('d/m') }}</small><strong>{{ $count }}</strong></div>
            <div class="dato plata"><small>Total vendido</small><strong>{{ $crc($total) }}</strong></div>
        </div>
        <form class="filtros" method="GET" action="{{ route('sales.index') }}">
            <a class="pb {{ $day->isSameDay($today) ? 'pb-nar' : 'pb-borde' }}" href="{{ route('sales.index') }}" style="text-decoration:none">Hoy</a>
            <a class="pb {{ $day->isSameDay($ayer) ? 'pb-nar' : 'pb-borde' }}" href="{{ route('sales.index', ['fecha' => $ayer->toDateString()]) }}" style="text-decoration:none">Ayer</a>
            <input class="campo" type="date" name="fecha" value="{{ $day->toDateString() }}" max="{{ $today->toDateString() }}" onchange="this.form.submit()" aria-label="Otra fecha">
        </form>
    @endif

    <div class="acciones">
        <div class="buscar"><input type="search" id="buscar" placeholder="Buscar número, producto o cliente" style="padding-left:16px" autocomplete="off"></div>
    </div>

    <div class="chips">
        <button type="button" class="chip activo" data-estado="">Todas</button>
        <button type="button" class="chip" data-estado="ok">Completadas</button>
        <button type="button" class="chip" data-estado="anulada">Anuladas</button>
    </div>

    <div class="lista">
        @forelse ($sales as $s)
            <button type="button" class="fila {{ $s->isVoided() ? 'anulada' : '' }}" data-ver="venta-{{ $s->id }}"
                data-numero="{{ $s->number }}" data-tipo="{{ $s->isVoided() ? 'anulada' : 'ok' }}" data-texto="{{ $s->items->pluck('product_name')->implode(' ') }} {{ $s->client?->name }}">
                <strong>#{{ $s->number }} · {{ $s->sold_at->format('g:i a') }}</strong>
                <span class="monto-fila">{{ $crc($s->total) }}</span>
                <small>{{ $forma($s) }} · {{ $s->user->name }}</small>
                <span class="etq {{ $s->isVoided() ? 'roja' : '' }}">{{ $s->isVoided() ? 'Anulada' : ($s->returned > 0 ? 'Con devolución' : 'Completada') }}</span>
            </button>
        @empty
            <div class="vacio"><h3>No hay ventas para mostrar</h3></div>
        @endforelse
        <p class="nota" id="sin-resultados" hidden>No hay coincidencias.</p>
    </div>
</div>

@foreach ($sales as $s)
    <div class="hoja-wrap" id="venta-{{ $s->id }}" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>Venta #{{ $s->number }}</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                <p>{{ $s->sold_at->format('d/m/Y g:i a') }}<br>Cobró: {{ $s->user->name }}@if ($s->is_credit)<br><strong>Crédito: {{ $s->client?->name }}</strong>@endif</p>
                @foreach ($s->items as $i)
                    <div class="renglon"><span>{{ (float) $i->quantity }} × {{ $i->product_name }} ({{ $i->variant_name }})</span><strong>{{ $crc($i->subtotal) }}</strong></div>
                @endforeach
                @if ($s->discount > 0)
                    <div class="renglon"><span>Descuento: {{ $s->discount_reason }}</span><strong>−{{ $crc($s->discount) }}</strong></div>
                @endif
                <div class="total-venta">{{ $crc($s->total) }}</div>
                @foreach ($s->payments as $p)
                    <div class="renglon">
                        <span>{{ $p->currency === 'USD' ? 'Dólares $' . number_format($p->amount_foreign, 2) . ' a ' . $crc($p->exchange_rate) : $metodos[$p->method] }}</span>
                        <strong>{{ $crc($p->received) }}</strong>
                    </div>
                @endforeach
                @if (! $s->is_credit)
                    <div class="renglon"><span>Vuelto</span><strong>{{ $crc($s->payments->sum('change_given')) }}</strong></div>
                @elseif (! $s->isVoided())
                    <div class="renglon"><span>Abonado</span><strong>{{ $crc($s->credit_paid) }}</strong></div>
                    <div class="renglon"><span>Pendiente</span><strong>{{ $crc($s->balance()) }}</strong></div>
                @endif

                @foreach ($s->returns as $r)
                    <div class="renglon"><span>Devuelto: {{ $r->reason }}<br><small>{{ $r->created_at->format('d/m g:i a') }} · Efectivo entregado {{ $crc($r->cash_refund) }}</small></span><strong>−{{ $crc($r->amount) }}</strong></div>
                @endforeach

                <p><a class="pb pb-borde" href="{{ route('sales.ticket', $s) }}" data-imprimir target="_blank" rel="noopener" style="display:flex;align-items:center;justify-content:center;min-height:44px;text-decoration:none">Imprimir ticket</a></p>
                @include('ventas.imprimir')
                @php $ya = $s->returns->flatMap->items; @endphp
                @if (! $s->isVoided() && $s->cashSession?->status === 'open' && ($isAdmin || $s->user_id === auth()->id()) && $s->items->sum('quantity') > $ya->sum('quantity'))
                    <details>
                        <summary style="min-height:44px;padding-top:12px;font-weight:800;color:#0B4F8A;cursor:pointer">Devolver productos</summary>
                        <form method="POST" action="{{ route('sales.return', $s) }}" data-devolver>
                            @csrf
                            <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <input type="hidden" name="sale_id" value="{{ $s->id }}">
                            @foreach ($s->items as $i)
                                @php $queda = (int) $i->quantity - (int) $ya->where('sale_item_id', $i->id)->sum('quantity'); @endphp
                                @if ($queda > 0)
                                    <div class="campo-grupo"><label>{{ $i->product_name }} ({{ $i->variant_name }}), máximo {{ $queda }}</label><input class="campo" type="number" name="qty[{{ $i->id }}]" min="0" max="{{ $queda }}" step="1" inputmode="numeric" placeholder="0"></div>
                                @endif
                            @endforeach
                            <div class="campo-grupo"><label>Motivo</label><input class="campo" name="reason" maxlength="200" required></div>
                            <div class="campo-grupo"><label class="sw-label"><input type="checkbox" class="sw-check" name="restock" value="1"><span class="sw-visual"></span>Vuelve al inventario</label></div>
                            <button class="pb pb-nar" style="width:100%">Confirmar devolución</button>
                        </form>
                    </details>
                @endif

                @if ($s->isVoided())
                    <div class="errores">Anulada por {{ $s->voidedBy?->name }} el {{ $s->voided_at->format('d/m/Y g:i a') }}.<br>Motivo: {{ $s->void_reason }}</div>
                @elseif ($s->cashSession?->status !== 'open')
                    <p class="nota">No se puede anular: la caja de esta venta ya está cerrada.</p>
                @elseif ($s->returns->isNotEmpty())
                    <p class="nota">Con devoluciones ya no se puede anular completa.</p>
                @elseif ($isAdmin || $s->user_id === auth()->id())
                    <form data-anular="{{ route('sales.void', $s) }}">
                        <div class="campo-grupo"><label>Motivo de la anulación</label><input class="campo" name="reason" maxlength="200" required></div>
                        <p class="errores" hidden></p>
                        <p><button class="pb pb-cor">Anular venta</button></p>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
(() => {
    const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const token = $('#ventas').dataset.token;

    const abrir = (h) => { h.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => h.classList.add('abierta'), 20); };
    const cerrar = (h) => { h.classList.remove('abierta'); document.documentElement.classList.remove('sin-scroll'); setTimeout(() => h.hidden = true, 320); };
    $$('[data-ver]').forEach((b) => b.onclick = () => abrir(document.getElementById(b.dataset.ver)));
    $$('[data-cerrar]').forEach((b) => b.onclick = () => cerrar(b.closest('.hoja-wrap')));

    const plano = (s) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    let estado = '';
    const filtrar = () => {
        const texto = plano($('#buscar').value.trim().replace('#', ''));
        let hay = 0;
        $$('.fila').forEach((f) => {
            const coincide = !texto || (/^\d+$/.test(texto) ? f.dataset.numero.startsWith(texto) : plano(f.dataset.texto).includes(texto));
            const ver = coincide && (!estado || f.dataset.tipo === estado);
            f.hidden = !ver;
            if (ver) hay++;
        });
        $('#sin-resultados').hidden = hay > 0 || !$('.fila');
    };
    $('#buscar').oninput = filtrar;
    $$('[data-estado]').forEach((c) => c.onclick = () => {
        estado = c.dataset.estado;
        $$('[data-estado]').forEach((x) => x.classList.toggle('activo', x === c));
        filtrar();
    });

    $$('[data-anular]').forEach((f) => f.onsubmit = async (e) => {
        e.preventDefault();
        const boton = $('button', f), error = $('.errores', f);
        const fallo = (t) => { error.textContent = t; error.hidden = false; boton.disabled = false; };
        boton.disabled = true;
        try {
            const r = await fetch(f.dataset.anular, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ reason: f.reason.value.trim() })
            });
            const json = await r.json().catch(() => ({}));
            if (r.ok) return location.reload();
            fallo(r.status === 419 ? 'La sesión venció. Recarga la página.' : json.message || 'No se pudo anular.');
        } catch (x) {
            fallo('Sin conexión. Intenta de nuevo.');
        }
    });

    $$('.toast').forEach((x) => setTimeout(() => x.remove(), 7000));
    const previa = $('#reabrir').dataset.id;
    if (previa && document.getElementById('venta-' + previa)) abrir(document.getElementById('venta-' + previa));
    $$('[data-devolver]').forEach((f) => f.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        e.submitter.disabled = true;
    });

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