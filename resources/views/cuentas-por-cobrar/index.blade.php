@extends('layouts.modulo')
@section('modulo', 'Cuentas por cobrar')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.gris { border-left-color: #F58220; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .buscar { display: flex; margin-bottom: 6px; }
    .buscar .campo { flex: 1; min-width: 0; min-height: 44px; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); transition: transform .15s, box-shadow .15s; animation: subir .3s ease both; }
    .fila:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila[hidden] { display: none; }
    .fila strong, .fila small { overflow-wrap: anywhere; }
    .fila small { grid-column: 1; }
    .filtros { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-bottom: 6px; }
    .filtro { min-height: 44px; border: 0; border-radius: 999px; background: #D6EEFC; color: #0B4F8A; font: inherit; font-weight: 800; cursor: pointer; }
    .filtro.activo { background: #0B4F8A; color: #fff; }
    .etq { grid-column: 2; grid-row: 1 / 3; border-radius: 999px; padding: 3px 12px; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .mov { display: flex; justify-content: space-between; gap: 10px; padding: 8px 0; border-bottom: 1px dashed #cfe3f3; font-weight: 700; }
    .mov small { display: block; font-weight: 600; color: #5b6b79; }
    .mov.anulado { opacity: .55; text-decoration: line-through; }
    .titulo-sec { margin: 14px 0 2px; color: #0B4F8A; font-size: 1rem; }
    .anular summary { min-height: 44px; padding-top: 12px; color: #a3281a; font-weight: 800; cursor: pointer; }
    .anular .pb { margin-top: 6px; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
</style>
@endpush

@section('contenido')
@php
    $plata = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $formas = ['cash' => 'Efectivo', 'sinpe' => 'SINPE', 'transfer' => 'Transferencia'];
    $reabrir = $errors->any() ? old('client_id') : '';
@endphp

<div class="prod" id="cobrar" data-reabrir="{{ $reabrir }}">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
        @if ($errors->any())<div class="toast err">{{ $errors->first() }}</div>@endif
    </div>

    <div class="resumen">
        <div class="dato gris"><small>Por cobrar</small><strong>{{ $plata($total) }}</strong></div>
        <div class="dato"><small>Clientes que deben</small><strong>{{ $clients->where('debt', '>', 0)->count() }}</strong></div>
    </div>

    <div class="buscar">
        <input class="campo" type="search" id="buscar" style="padding-left:16px" placeholder="Buscar cliente" autocomplete="off" aria-label="Buscar cliente">
    </div>

    <nav class="filtros">
        <button type="button" class="filtro activo" data-f="pendiente">Pendientes</button>
        <button type="button" class="filtro" data-f="pagado">Pagados</button>
    </nav>
    <p class="nota" id="sin" hidden>No hay clientes para mostrar.</p>

    <div class="lista">
        @forelse ($clients as $fila)
            <button type="button" class="fila" data-abrir="{{ $fila['client']->id }}" data-estado="{{ $fila['debt'] > 0 ? 'pendiente' : 'pagado' }}" data-n="{{ $fila['client']->name }}" data-busca="{{ $fila['client']->name }} {{ $fila['client']->phone }} {{ (int) round($fila['debt']) }} {{ $plata($fila['debt']) }} {{ $fila['sales']->pluck('number')->implode(' ') }}">
                <strong>{{ $fila['client']->name }}</strong>
                <small>{{ $fila['sales']->count() }} {{ $fila['sales']->count() === 1 ? 'venta pendiente' : 'ventas pendientes' }}</small>
                <span class="etq">{{ $fila['debt'] > 0 ? $plata($fila['debt']) : 'Al día' }}</span>
            </button>
        @empty
            <div class="vacio"><h3>Nadie debe plata</h3></div>
        @endforelse
    </div>
</div>

@foreach ($clients as $fila)
    @php $c = $fila['client']; @endphp
    <div class="hoja-wrap" id="hoja-{{ $c->id }}" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab">
                <h2>{{ $c->name }}</h2>
                <button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button>
            </div>
            <div class="hoja-cuerpo">
                @if ($errors->any() && (string) $reabrir === (string) $c->id)
                    <div class="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif

                @if ($fila['debt'] > 0)
                    @if (! $session)
                        <div class="errores">Abre la caja para recibir abonos.</div>
                    @else
                        <form method="POST" action="{{ route('receivables.store') }}" id="abono-{{ $c->id }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <input type="hidden" name="client_id" value="{{ $c->id }}">
                            <div class="campo-grupo">
                                <label>Abono ₡ (debe {{ $plata($fila['debt']) }})</label>
                                <input class="campo" type="number" name="amount" min="1" max="{{ (int) round($fila['debt']) }}" step="1" inputmode="numeric" required>
                                <button type="button" class="pb pb-borde" data-todo="{{ (int) round($fila['debt']) }}" style="margin-top:6px">Pagar todo</button>
                            </div>
                            <div class="campo-grupo">
                                <label>Forma de pago</label>
                                <select class="campo" name="method">
                                    @foreach ($formas as $clave => $nombre)
                                        <option value="{{ $clave }}">{{ $nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="campo-grupo">
                                <label>Referencia (opcional)</label>
                                <input class="campo" name="reference" maxlength="100">
                            </div>
                        </form>
                    @endif

                    <h3 class="titulo-sec">Ventas pendientes</h3>
                    @foreach ($fila['sales'] as $s)
                        <div class="mov">
                            <span>Venta #{{ $s->number }}<small>{{ $s->created_at->format('d/m/Y g:i a') }} · Total {{ $plata($s->total) }}</small></span>
                            <span>{{ $plata($s->balance()) }}</span>
                        </div>
                    @endforeach
                @endif

                @if ($fila['payments']->isNotEmpty())
                    <h3 class="titulo-sec">Abonos</h3>
                    @foreach ($fila['payments'] as $batch => $grupo)
                        @php $p = $grupo->first(); @endphp
                        <div class="mov {{ $p->voided_at ? 'anulado' : '' }}">
                            <span>{{ $formas[$p->method] ?? $p->method }}<small>{{ \Carbon\Carbon::parse($p->paid_at)->format('d/m/Y g:i a') }} · {{ $p->user?->name }}{{ $p->reference ? ' · ' . $p->reference : '' }}</small></span>
                            <span>{{ $plata($grupo->sum('amount')) }}</span>
                        </div>
                        @if (! $p->voided_at && $session && $p->cash_session_id === $session->id)
                            <details class="anular">
                                <summary>Anular este abono</summary>
                                <form method="POST" action="{{ route('receivables.void', $batch) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="client_id" value="{{ $c->id }}">
                                    <input class="campo" name="reason" maxlength="200" placeholder="Motivo (obligatorio)" required>
                                    <button class="pb pb-cor">Anular abono</button>
                                </form>
                            </details>
                        @endif
                    @endforeach
                @endif
            </div>
            @if ($fila['debt'] > 0 && $session)
                <div class="hoja-pie"><button class="pb pb-nar" form="abono-{{ $c->id }}">Registrar abono</button></div>
            @endif
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
(() => {
    const $$ = (s) => [...document.querySelectorAll(s)];
    let abierta = null;

    const abrir = (id) => {
        abierta = document.getElementById('hoja-' + id);
        if (!abierta) return;
        abierta.hidden = false;
        document.documentElement.classList.add('sin-scroll');
        setTimeout(() => abierta.classList.add('abierta'), 20);
    };
    const cerrar = () => {
        const h = abierta;
        if (!h) return;
        h.classList.remove('abierta');
        document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    };

    $$('[data-abrir]').forEach((f) => f.onclick = () => abrir(f.dataset.abrir));
    $$('[data-cerrar]').forEach((b) => b.onclick = cerrar);
    $$('[data-todo]').forEach((b) => b.onclick = () => b.closest('form').elements['amount'].value = b.dataset.todo);
    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));

    $$('.hoja form').forEach((f) => f.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        if (e.submitter) e.submitter.disabled = true;
    });

    const plano = (s) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    let estado = 'pendiente';
    const buscar = document.getElementById('buscar');
    const filtrar = () => {
        const palabras = plano(buscar.value).split(/\s+/).filter(Boolean);
        let hay = 0;
        $$('[data-abrir]').forEach((f) => {
            // Al escribir se busca en todos; sin texto manda el filtro
            const ver = palabras.length
                ? palabras.every((p) => plano(f.dataset.busca).includes(p))
                : f.dataset.estado === estado;
            f.hidden = !ver;
            if (ver) hay++;
        });
        $$('[data-f]').forEach((b) => b.classList.toggle('activo', !palabras.length && b.dataset.f === estado));
        document.getElementById('sin').hidden = hay > 0;
    };
    buscar.oninput = filtrar;
    $$('[data-f]').forEach((b) => b.onclick = () => {
        estado = b.dataset.f;
        buscar.value = '';
        $$('[data-f]').forEach((x) => x.classList.toggle('activo', x === b));
        filtrar();
    });
    filtrar();

    const reabrir = document.getElementById('cobrar').dataset.reabrir;
    if (reabrir) abrir(reabrir);

    const lista = document.querySelector('.lista');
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