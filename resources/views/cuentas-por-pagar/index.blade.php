@extends('layouts.modulo')
@section('modulo', 'Cuentas por pagar')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #F58220; }
    .dato.vencido { border-left-color: #E8503A; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .buscar { display: flex; gap: 8px; margin-bottom: 6px; }
    .buscar .campo { flex: 1; min-width: 0; }
    .buscar .campo, .buscar .pb { min-height: 44px; padding-top: 6px; padding-bottom: 6px; }
    .filtros { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px; margin-bottom: 6px; }
    .filtro { display: flex; align-items: center; justify-content: center; min-height: 44px; border-radius: 999px; background: #D6EEFC; color: #0B4F8A; font-weight: 800; text-decoration: none; }
    .filtro.activo { background: #0B4F8A; color: #fff; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); transition: transform .15s, box-shadow .15s; animation: subir .3s ease both; }
    .fila:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila strong { overflow-wrap: anywhere; }
    .fila .monto-fila { font-size: 1rem; font-weight: 800; text-align: right; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .etq { display: inline-block; justify-self: end; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; }
    .etq-vencida { background: #E8503A; color: #fff; }
    .etq-pronto { background: #FFC400; color: #1B2A38; }
    .etq-aldia { background: #D6EEFC; color: #0B4F8A; }
    .etq-pagada { background: #7AB317; color: #1B2A38; }
    .renglon { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 2px solid #D6EEFC; }
    .renglon.tachado { opacity: .55; text-decoration: line-through; }
    .total-compra { font-size: 1.4rem; font-weight: 800; text-align: right; margin: 10px 0; }
    .saldo { background: #D6EEFC; border-radius: 14px; padding: 12px; font-weight: 800; margin: 10px 0; }
    .abono { display: grid; gap: 8px; margin-top: 10px; }
    .paginas { display: flex; gap: 10px; justify-content: center; margin: 8px 0 0; }
    .vacio { text-align: center; font-weight: 700; padding: 24px; }
    @media (max-width: 699px) {
        .paginas { padding-bottom: 68px; }
    }
</style>
@endpush

@section('contenido')
@php
    $crc = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $hoy = now()->startOfDay();
    $limite = now()->startOfDay()->addDays(7);
    $abonoDe = old('abono_de');
    $estado = function ($p) use ($hoy, $limite) {
        if ((float) $p->paid_total >= (float) $p->total) return ['pagada', 'Pagada'];
        if ($p->due_date && $p->due_date->lt($hoy)) return ['vencida', 'Vencida'];
        if ($p->due_date && $p->due_date->lte($limite)) return ['pronto', 'Vence pronto'];
        return ['aldia', 'Al día'];
    };
@endphp

<div class="prod" id="pagar" data-reabrir="{{ $errors->any() ? $abonoDe : '' }}">
    @if (session('ok'))
        <div class="toast ok">✓ {{ session('ok') }}</div>
    @endif

    <div class="resumen">
        <div class="dato"><small>Total que se debe</small><strong>{{ $crc($debt) }}</strong></div>
        <div class="dato vencido"><small>Vencido</small><strong>{{ $crc($overdue) }}</strong></div>
    </div>

    <form class="buscar" method="GET" action="{{ route('payables.index') }}">
        <input type="hidden" name="estado" value="{{ $filter }}">
        <input class="campo" name="q" id="q" value="{{ $search }}" placeholder="Buscar proveedor o ingrediente" list="proveedores" autocomplete="off">
        <datalist id="proveedores">
            @foreach ($suppliers as $s)
                <option value="{{ $s }}"></option>
            @endforeach
        </datalist>
        <button class="pb pb-nar">Buscar</button>
    </form>

    <div class="filtros">
        @foreach (['pendientes' => 'Pendientes', 'vencidas' => 'Vencidas', 'pagadas' => 'Pagadas'] as $clave => $nombre)
            <a class="filtro {{ $search === '' && $filter === $clave ? 'activo' : '' }}" href="{{ route('payables.index', ['estado' => $clave]) }}">{{ $nombre }}</a>
        @endforeach
    </div>

    <div class="lista">
        @forelse ($purchases as $p)
            @php [$clase, $texto] = $estado($p); @endphp
            <button type="button" class="fila" data-ver="hoja-ver-{{ $p->id }}">
                <strong>{{ $p->supplier ?: 'Sin proveedor' }}</strong>
                <span class="monto-fila">{{ $crc($p->total - $p->paid_total) }}</span>
                <small>{{ $p->due_date ? 'Vence ' . $p->due_date->format('d/m/Y') : 'Sin fecha límite' }}</small>
                <span class="etq etq-{{ $clase }}">{{ $texto }}</span>
            </button>
        @empty
            <div class="vacio">No hay cuentas en esta lista.</div>
        @endforelse
    </div>

    @if ($purchases->hasPages())
        <div class="paginas">
            @if ($purchases->previousPageUrl())
                <a class="filtro" style="padding:0 18px" href="{{ $purchases->previousPageUrl() }}">Anterior</a>
            @endif
            @if ($purchases->nextPageUrl())
                <a class="filtro" style="padding:0 18px" href="{{ $purchases->nextPageUrl() }}">Siguiente</a>
            @endif
        </div>
    @endif
</div>

@foreach ($purchases as $p)
    @php
        [$clase, $texto] = $estado($p);
        $saldo = (int) round($p->total - $p->paid_total);
    @endphp
    <div class="hoja-wrap" id="hoja-ver-{{ $p->id }}" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>Detalle de cuenta</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                <div class="renglon"><strong>{{ $p->supplier ?: 'Sin proveedor' }}</strong><span class="etq etq-{{ $clase }}">{{ $texto }}</span></div>
                <p>
                    Fecha: {{ $p->purchased_at->format('d/m/Y') }}<br>
                    Registró: {{ $p->user->name }}
                    @if ($p->due_date)<br>Fecha límite: {{ $p->due_date->format('d/m/Y') }}@endif
                    @if ($p->notes)<br>Nota: {{ $p->notes }}@endif
                </p>

                @foreach ($p->items as $it)
                    @php
                        $div = $it->ingredient->unit === 'und' ? 1 : 1000;
                        $u = ['g' => 'kg', 'ml' => 'L', 'und' => 'und'][$it->ingredient->unit];
                    @endphp
                    <div class="renglon">
                        <div><strong>{{ $it->ingredient->name }}</strong><br><small>{{ (float) $it->quantity / $div }} {{ $u }} · {{ $crc($it->unit_cost * $div) }} por {{ $u }}</small></div>
                        <strong>{{ $crc($it->subtotal) }}</strong>
                    </div>
                @endforeach
                <div class="total-compra">Total: {{ $crc($p->total) }}</div>
                <div class="saldo">Abonado: {{ $crc($p->paid_total) }} · Saldo: {{ $crc($saldo) }}</div>

                @foreach ($p->payments as $a)
                    <div class="renglon {{ $a->voided_at ? 'tachado' : '' }}">
                        <div><strong>{{ $crc($a->amount) }}</strong> · {{ ucfirst($a->method) }}<br>
                            <small>{{ $a->paid_at->format('d/m/Y H:i') }} · {{ $a->user->name }}{{ $a->reference ? ' · Ref. ' . $a->reference : '' }}{{ $a->voided_at ? ' · ' . $a->void_reason : '' }}</small></div>
                    </div>
                @endforeach

                @if ($saldo > 0)
                    <form class="abono" method="POST" action="{{ route('payables.pay', $p) }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <input type="hidden" name="abono_de" value="{{ $p->id }}">
                        <h3>Registrar abono</h3>
                        @if ($abonoDe == $p->id && $errors->any())
                            <div class="errores">{{ $errors->first() }}</div>
                        @endif
                        <input class="campo monto-abono" type="number" name="amount" min="1" max="{{ $saldo }}" step="1" inputmode="numeric" placeholder="Monto ₡" value="{{ $abonoDe == $p->id ? old('amount') : '' }}" required>
                        <button type="button" class="pb" data-todo="{{ $saldo }}">Pagar todo</button>
                        <select class="campo" name="method">
                            <option value="efectivo">Efectivo</option>
                            <option value="sinpe">SINPE</option>
                            <option value="transferencia">Transferencia</option>
                        </select>
                                                    <label class="marca" data-caja="method" data-valor="efectivo"><input type="checkbox" name="from_cash" value="1"> Salió de la caja</label>
                        <input class="campo" name="reference" maxlength="60" placeholder="Referencia (opcional)">
                        <button class="pb pb-nar">Guardar abono</button>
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
    const lista = $('.lista'), caja = $('#q');

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));

    const abrir = (h) => { h.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => h.classList.add('abierta'), 20); };
    const cerrar = (h) => {
        h.classList.remove('abierta');
        document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    };

    document.addEventListener('click', (e) => {
        const ver = e.target.closest('[data-ver]'), x = e.target.closest('[data-cerrar]'), todo = e.target.closest('[data-todo]');
        if (ver) abrir(document.getElementById(ver.dataset.ver));
        if (x) cerrar(x.closest('.hoja-wrap'));
        if (todo) $('.monto-abono', todo.closest('form')).value = todo.dataset.todo;
    });

    document.addEventListener('submit', (e) => {
        if (!e.target.classList.contains('abono')) return;
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        $('.pb-nar', e.target).disabled = true;
    });

    const ajustar = () => {
        for (let el = lista.parentElement; el && el !== document.documentElement; el = el.parentElement) {
            el.style.paddingBottom = el.style.marginBottom = el.style.minHeight = '0';
        }
        lista.style.maxHeight = '';
        const sobra = document.documentElement.scrollHeight - innerHeight;
        if (sobra > 0) lista.style.maxHeight = Math.max(200, lista.offsetHeight - sobra - 8) + 'px';
    };

    let espera, turno = 0;
    const buscar = async () => {
        const mio = ++turno;
        const url = new URL(caja.form.action);
        url.search = new URLSearchParams(new FormData(caja.form));
        try {
            const r = await fetch(url);
            if (!r.ok) return;
            const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
            if (mio !== turno) return;
            lista.innerHTML = $('.lista', doc).innerHTML;
            $('.filtros').replaceWith($('.filtros', doc));
            $$('.hoja-wrap').forEach((h) => h.remove());
            $('#pagar').after(...$$('.hoja-wrap', doc));
            $('.paginas')?.remove();
            const paginas = $('.paginas', doc);
            if (paginas) lista.after(paginas);
            ajustar();
        } catch (error) {
            alert('Sin internet. Intente de nuevo.');
        }
    };
    caja.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(buscar, 300); });

    const previa = document.getElementById('hoja-ver-' + $('#pagar').dataset.reabrir);
    if (previa) abrir(previa);

    addEventListener('resize', ajustar);
    addEventListener('load', ajustar);
    ajustar();
})();
</script>
@endpush
@push('estilos')
<style>
    .marca { display: flex; align-items: center; gap: 10px; min-height: 44px; font-weight: 700; grid-column: 1 / -1; }
    .marca input { width: 22px; height: 22px; }
</style>
@endpush

@push('scripts')
<script>
document.querySelectorAll('[data-caja]').forEach((marca) => {
    const control = marca.closest('form').querySelector('[name="' + marca.dataset.caja + '"]');
    const revisar = () => {
        const ver = control.value === marca.dataset.valor;
        marca.style.display = ver ? 'flex' : 'none';
        marca.querySelector('input').disabled = ! ver;
    };
    control.addEventListener('change', revisar);
    revisar();
});
</script>
@endpush