@extends('layouts.modulo')
@section('modulo', 'Caja')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.efectivo { border-left-color: #7AB317; }
    .dato.sinpe { border-left-color: #3BB0F0; }
    .dato.tarjeta { border-left-color: #F58220; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .prod .acciones { margin-top: 0; margin-bottom: 6px; }
    .pestanas { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-bottom: 8px; }
    .pestanas button { min-height: 44px; border: 0; border-radius: 999px; background: #fff; color: #0B4F8A; font: inherit; font-weight: 800; cursor: pointer; transition: background .2s, color .2s; }
    .pestanas button.activa { background: #0B4F8A; color: #fff; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .panel { display: grid; gap: 6px; align-content: start; }
    .panel[hidden] { display: none; }
    .tarjeta-caja { background: #fff; border-radius: 16px; padding: 4px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); animation: subir .3s ease both; }
    .renglon { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 2px solid #D6EEFC; }
    .tarjeta-caja .renglon:last-child { border-bottom: 0; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; min-width: 0; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; box-shadow: 0 4px 14px rgba(11,79,138,.10); animation: subir .3s ease both; transition: box-shadow .15s; }
    button.fila { cursor: pointer; }
    button.fila:hover { box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila strong { overflow-wrap: anywhere; }
    .fila .monto-fila { font-size: 1rem; font-weight: 800; text-align: right; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .etq { display: inline-block; justify-self: end; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .etq.bien { background: #E3F2C6; color: #2F4A06; }
    .etq.mal { background: #FBD9D4; color: #8A1F10; }
    .paginas { margin: 8px 0 0; }
    @media (min-width: 700px) {
        .resumen { grid-template-columns: repeat(4, 1fr); }
    }
    @media (max-width: 699px) {
        .paginas { padding-bottom: 68px; }
    }
        .dato.total { grid-column: 1 / -1; background: #0B4F8A; border-left-color: #FFC400; }
    .dato.total small, .dato.total strong { color: #fff; }
    .dato.total strong { font-size: 1.6rem; }
    .dato.total.negativo { background: #E8503A; }
</style>
@endpush

@section('contenido')
@php
    $crc = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $usd = fn ($n) => '$' . number_format((float) $n, 2, ',', '.');
    $reabrir = $errors->any() ? old('form') : null;
    $hayHoja = $session ? in_array($reabrir, ['mov', 'cerrar']) : $reabrir === 'abrir';
@endphp

<div class="prod" id="caja" data-reabrir="{{ $hayHoja ? $reabrir : '' }}">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
    </div>

    @if ($errors->any() && ! $hayHoja)
        <div class="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    @if ($session)
        <div class="resumen">
            <div class="dato"><small>Efectivo inicial</small><strong>{{ $crc($summary['opening']) }}</strong></div>
            <div class="dato efectivo"><small>Ventas en efectivo</small><strong>{{ $crc($summary['sales_cash']) }}</strong></div>
            <div class="dato sinpe"><small>SINPE</small><strong>{{ $crc($summary['sinpe']) }}</strong></div>
            <div class="dato tarjeta"><small>Tarjeta</small><strong>{{ $crc($summary['card']) }}</strong></div>
                        @if (auth()->user()->role === 'admin')
                <div class="dato total {{ $summary['expected_cash'] < 0 ? 'negativo' : '' }}">
                    <small>Total que debe haber en caja</small>
                    <strong>{{ $crc($summary['expected_cash']) }}@if ($summary['expected_usd'] != 0) · {{ $usd($summary['expected_usd']) }}@endif</strong>
                </div>
            @endif
        </div>

        <div class="acciones acciones-solo">
            <button type="button" class="pb" data-abrir="hoja-cerrar">Cerrar caja</button>
            <button type="button" class="pb pb-nar pb-fab" data-abrir="hoja-mov">+ Retiro o ingreso</button>
        </div>
    @else
        <div class="acciones acciones-solo">
            <button type="button" class="pb pb-nar pb-fab" data-abrir="hoja-abrir">+ Abrir caja</button>
        </div>
    @endif

    <div class="pestanas">
        <button type="button" class="activa" data-pestana="actual">Caja actual</button>
        <button type="button" data-pestana="historial">Historial</button>
    </div>

    <div class="lista">
        <div class="panel" data-panel="actual">
            @if ($session)
                <div class="tarjeta-caja">
                    <div class="renglon"><span>Abrió</span><strong>{{ $session->user->name }} · {{ $session->opened_at->format('d/m g:i a') }}</strong></div>
                    <div class="renglon"><span>Gastos</span><strong>{{ $crc($summary['expenses']) }}</strong></div>
                    <div class="renglon"><span>Compras de contado</span><strong>{{ $crc($summary['purchases']) }}</strong></div>
                    <div class="renglon"><span>Abonos a proveedores</span><strong>{{ $crc($summary['abonos']) }}</strong></div>
                                        <div class="renglon"><span>Vales a empleados</span><strong>{{ $crc($summary['advances']) }}</strong></div>
                    <div class="renglon"><span>Pagos de planilla</span><strong>{{ $crc($summary['payrolls']) }}</strong></div>
                    <div class="renglon"><span>Cobros de crédito en efectivo</span><strong>+{{ $crc($summary['cobros_cash']) }}</strong></div>
                    <div class="renglon"><span>Cobros por SINPE o transferencia</span><strong>{{ $crc($summary['cobros_sinpe'] + $summary['cobros_transfer']) }}</strong></div>
                    <div class="renglon"><span>Devoluciones en efectivo</span><strong>−{{ $crc($summary['refunds']) }}</strong></div>
                    <div class="renglon"><span>Retiros</span><strong>{{ $crc($summary['out_crc']) }}@if ($summary['out_usd'] > 0) · {{ $usd($summary['out_usd']) }}@endif</strong></div>
                    <div class="renglon"><span>Ingresos</span><strong>{{ $crc($summary['in_crc']) }}@if ($summary['in_usd'] > 0) · {{ $usd($summary['in_usd']) }}@endif</strong></div>
                    @if ($summary['sales_usd'] > 0)
                        <div class="renglon"><span>Dólares recibidos</span><strong>{{ $usd($summary['sales_usd']) }}</strong></div>
                        <div class="renglon"><span>Vuelto de pagos en dólares</span><strong>{{ $crc($summary['usd_change']) }}</strong></div>
                    @endif
                </div>

                @foreach ($movements as $m)
                    <div class="fila">
                        <strong>{{ $m->reason }}</strong>
                        <span class="monto-fila">{{ $m->type === 'out' ? '−' : '+' }}{{ $m->currency === 'USD' ? $usd($m->amount) : $crc($m->amount) }}</span>
                        <small>{{ $m->created_at->format('g:i a') }} · {{ $m->user->name }}</small>
                        <span class="etq {{ $m->type === 'out' ? 'mal' : 'bien' }}">{{ $m->type === 'out' ? 'Retiro' : 'Ingreso' }}</span>
                    </div>
                @endforeach
            @else
                <div class="vacio"><h3>La caja está cerrada</h3></div>
            @endif
        </div>

        <div class="panel" data-panel="historial" hidden>
            @forelse ($history as $h)
                @php
                    $cuadra = abs($h->difference) < 0.5 && abs($h->counted_usd - $h->expected_usd) < 0.01;
                @endphp
                <button type="button" class="fila" data-abrir="hoja-ver-{{ $h->id }}">
                    <strong>{{ $h->closed_at->format('d/m/Y g:i a') }}</strong>
                    <span class="monto-fila">{{ $crc($h->counted_cash) }}</span>
                    <small>Cerró {{ $h->closer?->name }}</small>
                    <span class="etq {{ $cuadra ? 'bien' : 'mal' }}">{{ $cuadra ? 'Cuadra' : 'Con diferencia' }}</span>
                </button>
            @empty
                <div class="vacio"><h3>Todavía no hay cierres</h3></div>
            @endforelse
        </div>
    </div>

    <div class="paginas"></div>
</div>

@foreach ($history as $h)
    <div class="hoja-wrap" id="hoja-ver-{{ $h->id }}" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>Detalle del cierre</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                <div class="renglon"><span>Abrió</span><strong>{{ $h->user->name }} · {{ $h->opened_at->format('d/m g:i a') }}</strong></div>
                <div class="renglon"><span>Cerró</span><strong>{{ $h->closer?->name }} · {{ $h->closed_at->format('d/m g:i a') }}</strong></div>
                <div class="renglon"><span>Efectivo inicial</span><strong>{{ $crc($h->opening_amount) }}</strong></div>
                <div class="renglon"><span>Debía haber</span><strong>{{ $crc($h->expected_cash) }}</strong></div>
                <div class="renglon"><span>Se contó</span><strong>{{ $crc($h->counted_cash) }}</strong></div>
                <div class="renglon"><span>Diferencia</span><strong>{{ $h->difference < 0 ? '−' : '' }}{{ $crc(abs($h->difference)) }}</strong></div>
                @if ($h->expected_usd != 0 || $h->counted_usd != 0)
                    <div class="renglon"><span>Dólares: debía haber</span><strong>{{ $usd($h->expected_usd) }}</strong></div>
                    <div class="renglon"><span>Dólares contados</span><strong>{{ $usd($h->counted_usd) }}</strong></div>
                @endif
                @if ($h->notes)<p>Nota: {{ $h->notes }}</p>@endif
            </div>
        </div>
    </div>
@endforeach

@if ($session)
    <div class="hoja-wrap" id="hoja-mov" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <form class="hoja" method="POST" action="{{ route('cash.movement') }}">
            @csrf
            <input type="hidden" name="form" value="mov">
            <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="cash_session_id" value="{{ $session->id }}">
            <div class="hoja-cab"><h2>Retiro o ingreso</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                @if ($reabrir === 'mov')
                    <div class="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <div class="campo-grupo"><label>Tipo</label><select class="campo" name="type">
                    <option value="out" @selected(old('type') === 'out')>Retiro (sale plata)</option>
                    <option value="in" @selected(old('type') === 'in')>Ingreso (entra plata)</option>
                </select></div>
                <div class="campo-grupo"><label>Moneda</label><select class="campo" name="currency">
                    <option value="CRC" @selected(old('currency') === 'CRC')>Colones ₡</option>
                    <option value="USD" @selected(old('currency') === 'USD')>Dólares $</option>
                </select></div>
                <div class="campo-grupo"><label>Monto</label><input class="campo" type="number" name="amount" min="0.01" step="0.01" inputmode="decimal" value="{{ old('amount') }}" required></div>
                <div class="campo-grupo"><label>Motivo</label><input class="campo" name="reason" maxlength="200" value="{{ old('reason') }}" required></div>
            </div>
            <div class="hoja-pie"><button class="pb pb-nar">Guardar</button></div>
        </form>
    </div>

    <div class="hoja-wrap" id="hoja-cerrar" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <form class="hoja" method="POST" action="{{ route('cash.close') }}">
            @csrf
            <input type="hidden" name="form" value="cerrar">
            <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="cash_session_id" value="{{ $session->id }}">
            <div class="hoja-cab"><h2>Cerrar caja</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                @if ($reabrir === 'cerrar')
                    <div class="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <p>Cuenta el efectivo y escribe lo que hay. Una caja cerrada no se puede volver a abrir.</p>
                <div class="campo-grupo"><label>Colones contados ₡</label><input class="campo" type="number" name="counted_cash" min="0" step="1" inputmode="numeric" value="{{ old('counted_cash') }}" required></div>
                <div class="campo-grupo"><label>Dólares contados $ (si hay)</label><input class="campo" type="number" name="counted_usd" min="0" step="0.01" inputmode="decimal" value="{{ old('counted_usd') }}"></div>
                <div class="campo-grupo"><label>Nota (obligatoria si no cuadra)</label><input class="campo" name="notes" maxlength="500" value="{{ old('notes') }}"></div>
            </div>
            <div class="hoja-pie"><button class="pb pb-nar">Cerrar caja</button></div>
        </form>
    </div>
@else
    <div class="hoja-wrap" id="hoja-abrir" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <form class="hoja" method="POST" action="{{ route('cash.open') }}">
            @csrf
            <input type="hidden" name="form" value="abrir">
            <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="hoja-cab"><h2>Abrir caja</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                @if ($reabrir === 'abrir')
                    <div class="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <div class="campo-grupo"><label>Efectivo inicial ₡</label><input class="campo" type="number" name="opening_amount" min="0" step="1" inputmode="numeric" value="{{ old('opening_amount') }}" required></div>
            </div>
            <div class="hoja-pie"><button class="pb pb-nar">Abrir caja</button></div>
        </form>
    </div>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));
    const abrir = (h) => { h.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => h.classList.add('abierta'), 20); };
    const cerrar = (h) => {
        h.classList.remove('abierta');
        if (!$('.hoja-wrap.abierta')) document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    };
    $$('[data-cerrar]').forEach((b) => b.onclick = () => cerrar(b.closest('.hoja-wrap')));
    $$('[data-abrir]').forEach((b) => b.onclick = () => abrir(document.getElementById(b.dataset.abrir)));

    $$('.hoja-wrap form').forEach((f) => f.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        $('button:not([type="button"]):not(.cerrar)', f).disabled = true;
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

    $$('[data-pestana]').forEach((b) => b.onclick = () => {
        $$('[data-pestana]').forEach((x) => x.classList.toggle('activa', x === b));
        $$('[data-panel]').forEach((p) => p.hidden = p.dataset.panel !== b.dataset.pestana);
        ajustar();
    });

    const reabrir = $('#caja').dataset.reabrir;
    if (reabrir) abrir($('#hoja-' + reabrir));

    addEventListener('resize', ajustar);
    addEventListener('load', ajustar);
    ajustar();
})();
</script>
@endpush