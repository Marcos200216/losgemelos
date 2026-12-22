@extends('layouts.modulo')
@section('modulo', 'Compras')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px; }
    .dato { background: #fff; border-radius: 16px; padding: 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.debe { border-left-color: #F58220; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.35rem; color: #0B4F8A; }
    .buscar { display: flex; gap: 8px; margin-bottom: 10px; }
    .buscar .campo { flex: 1; min-width: 0; }
    .filtros { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 6px; margin-bottom: 12px; }
    .filtro { display: flex; align-items: center; min-height: 44px; padding: 0 18px; border-radius: 999px; background: #D6EEFC; color: #0B4F8A; font-weight: 800; text-decoration: none; white-space: nowrap; }
    .filtro.activo { background: #0B4F8A; color: #fff; }
    .lista { display: grid; gap: 10px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 4px 12px; align-items: center; width: 100%; text-align: left; border: 0; border-radius: 16px; background: #fff; padding: 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); transition: transform .15s, box-shadow .15s; animation: subir .3s ease both; }
    .fila:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila strong { overflow-wrap: anywhere; }
    .fila .monto-fila { font-size: 1.15rem; font-weight: 800; text-align: right; }
    .fila .etq { justify-self: end; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .etq { display: inline-block; border-radius: 999px; padding: 3px 12px; font-size: .8rem; font-weight: 800; }
    .etq-contado { background: #D6EEFC; color: #0B4F8A; }
    .etq-pendiente { background: #FFC400; color: #1B2A38; }
    .etq-cancelada { background: #7AB317; color: #1B2A38; }
    .etq-anulada { background: #E8503A; color: #fff; }
    .renglon { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 2px solid #D6EEFC; }
    .renglon.tachado { opacity: .55; text-decoration: line-through; }
    .total-compra { font-size: 1.4rem; font-weight: 800; text-align: right; margin: 10px 0; }
    .saldo { background: #D6EEFC; border-radius: 14px; padding: 12px; font-weight: 800; margin: 10px 0; }
    .abono { display: grid; gap: 8px; margin-top: 10px; }
    .enlace { border: 0; background: none; color: #E8503A; font-weight: 800; min-height: 44px; cursor: pointer; }
    #lineas { margin-top: 18px; }
    #grupo-limite[hidden] { display: none; }
    .linea { display: grid; gap: 8px; grid-template-columns: 1fr 1fr 44px; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 2px solid #D6EEFC; }
    .linea select { grid-column: 1 / -1; }
    .linea .campo { min-width: 0; }
    .quitar { min-height: 44px; border: 0; border-radius: 12px; background: #E8503A; color: #fff; }
    .paginas { display: flex; gap: 10px; justify-content: center; margin: 16px 0; }
        .resumen { margin-bottom: 8px; }
    .dato { padding: 8px 14px; }
    .dato strong { font-size: 1.15rem; }
    .buscar { margin-bottom: 6px; }
    .buscar .campo, .buscar .pb { min-height: 44px; padding-top: 6px; padding-bottom: 6px; }
    .filtros { margin-bottom: 6px; padding-bottom: 2px; }
    .prod .acciones { margin-top: 0; margin-bottom: 6px; }
    .lista { gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { padding: 8px 14px; gap: 0 12px; border-radius: 12px; }
    .fila .monto-fila { font-size: 1rem; }
    .etq { padding: 1px 10px; font-size: .75rem; }
    .paginas { margin: 8px 0 0; }
        @media (max-width: 699px) {
        .filtros { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; overflow: visible; }
        .filtro { justify-content: center; padding: 0 2px; font-size: .78rem; }
        .paginas { padding-bottom: 68px; }
    }
</style>
@endpush

@section('contenido')
@php
    $crc = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $datosIng = $ingredients->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'unit' => $i->unit])->values();
    $viejas = array_values(old('items', []));
    $reabrir = $errors->any() && old('items') !== null;
    $abonoDe = old('abono_de');
    $filtros = ['todas' => 'Todas', 'pendientes' => 'Pendientes', 'canceladas' => 'Canceladas', 'anuladas' => 'Anuladas'];
    $estado = function ($p) {
        if ($p->voided_at) return ['anulada', 'Anulada'];
        if ($p->payment_type !== 'credito') return ['contado', 'Contado'];
        return (float) $p->paid_total >= (float) $p->total ? ['cancelada', 'Cancelada'] : ['pendiente', 'Pendiente'];
    };
@endphp

<div class="prod">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
        @error('void_reason')<div class="toast err">{{ $message }}</div>@enderror
    </div>

    <div class="resumen">
        <div class="dato"><small>Comprado este mes</small><strong>{{ $crc($monthTotal) }}</strong></div>
        <div class="dato debe"><small>Se debe</small><strong>{{ $crc($debt) }}</strong></div>
    </div>

    <form class="buscar" method="GET" action="{{ route('purchases.index') }}">
        <input type="hidden" name="estado" value="{{ $filter }}">
        <input class="campo" type="search" name="q" value="{{ $search }}" placeholder="Buscar proveedor o ingrediente">
        <button class="pb pb-nar">Buscar</button>
    </form>

    <nav class="filtros">
        @foreach ($filtros as $clave => $nombre)
            <a class="filtro {{ $filter === $clave ? 'activo' : '' }}" href="{{ route('purchases.index', ['estado' => $clave, 'q' => $search]) }}">{{ $nombre }}</a>
        @endforeach
    </nav>

    <div class="acciones acciones-solo">
        <button type="button" class="pb pb-nar pb-fab" id="nueva">+ Nueva compra</button>
    </div>

    <div class="lista">
        @forelse ($purchases as $p)
            @php [$clase, $texto] = $estado($p); @endphp
            <button type="button" class="fila" data-ver="hoja-ver-{{ $p->id }}">
                <strong>{{ $p->supplier ?: 'Sin proveedor' }}</strong>
               <span class="monto-fila">
    {{ $crc($p->total) }}
    @if ($clase === 'pendiente')
        <small style="display:block; color:#E8503A">Debe {{ $crc($p->total - $p->paid_total) }}</small>
    @endif
</span>
                <small>
                    {{ $p->purchased_at->format('d/m/Y') }} · {{ $p->items->count() }} {{ $p->items->count() === 1 ? 'ingrediente' : 'ingredientes' }}
                    @if ($clase === 'pendiente' && $p->due_date && $p->due_date->lt(today())) · <b>Vencida</b> @endif
                </small>
                <span class="etq etq-{{ $clase }}">{{ $texto }}</span>
            </button>
        @empty
            <div class="vacio"><h3>No hay compras para mostrar</h3></div>
        @endforelse
    </div>

    <div class="paginas">
        @if ($purchases->previousPageUrl())<a class="pb pb-nar" href="{{ $purchases->previousPageUrl() }}">Más nuevas</a>@endif
        @if ($purchases->nextPageUrl())<a class="pb pb-nar" href="{{ $purchases->nextPageUrl() }}">Más viejas</a>@endif
    </div>
</div>

@foreach ($purchases as $p)
    @php
        [$clase, $texto] = $estado($p);
        $saldo = (int) round($p->total - $p->paid_total);
    @endphp
    <div class="hoja-wrap" id="hoja-ver-{{ $p->id }}" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>Detalle de compra</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                <div class="renglon"><strong>{{ $p->supplier ?: 'Sin proveedor' }}</strong><span class="etq etq-{{ $clase }}">{{ $texto }}</span></div>
                <p>
                    Fecha: {{ $p->purchased_at->format('d/m/Y') }}<br>
                    Registró: {{ $p->user->name }}
                    @if ($p->due_date)<br>Fecha límite: {{ $p->due_date->format('d/m/Y') }}@endif
                    @if ($p->notes)<br>Nota: {{ $p->notes }}@endif
                    @if ($p->voided_at)<br><b>Motivo de anulación:</b> {{ $p->void_reason }}@endif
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

                @if ($p->payment_type === 'credito')
                    <div class="saldo">Abonado: {{ $crc($p->paid_total) }} · Saldo: {{ $crc($p->voided_at ? 0 : $saldo) }}</div>

                    @foreach ($p->payments as $a)
                        <div class="renglon {{ $a->voided_at ? 'tachado' : '' }}">
                            <div><strong>{{ $crc($a->amount) }}</strong> · {{ ucfirst($a->method) }}<br>
                                <small>{{ $a->paid_at->format('d/m/Y H:i') }} · {{ $a->user->name }}{{ $a->reference ? ' · Ref. ' . $a->reference : '' }}{{ $a->voided_at ? ' · ' . $a->void_reason : '' }}</small></div>
                            @if (! $a->voided_at)
                                <button type="button" class="enlace" data-anular="{{ route('purchases.payments.void', $a) }}" data-titulo="Anular abono">Anular</button>
                            @endif
                        </div>
                    @endforeach

                    @if (! $p->voided_at && $saldo > 0)
                        <form class="abono" method="POST" action="{{ route('purchases.pay', $p) }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ Str::uuid() }}">
                            <input type="hidden" name="abono_de" value="{{ $p->id }}">
                            <h3>Registrar abono</h3>
                            @if ($abonoDe == $p->id && $errors->any())
                                <div class="errores">{{ $errors->first() }}</div>
                            @endif
                            <input class="campo monto-abono" type="number" name="amount" min="1" max="{{ $saldo }}" step="1" placeholder="Monto ₡" value="{{ $abonoDe == $p->id ? old('amount') : '' }}" required>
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
                @endif
            </div>
            @if (! $p->voided_at)
                <div class="hoja-pie">
                    @if ($p->paid_total > 0)
                        <small>Para anular la compra, primero anule sus abonos.</small>
                    @else
                        <button type="button" class="pb pb-cor" data-anular="{{ route('purchases.void', $p) }}" data-titulo="Anular compra">Anular compra</button>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endforeach

<div class="hoja-wrap" id="hoja-compra" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" method="POST" action="{{ route('purchases.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ Str::uuid() }}">
        <div class="hoja-cab"><h2>Nueva compra</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($reabrir)
                <div class="errores">@foreach (collect($errors->all())->unique() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
            <div class="campo-grupo"><label>Fecha</label><input class="campo" type="date" name="purchased_at" value="{{ old('purchased_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
            <div class="campo-grupo"><label>Pago</label><select class="campo" name="payment_type" id="tipo">
                <option value="contado">Contado</option>
                <option value="credito" @selected(old('payment_type') === 'credito')>Crédito</option>
            </select></div>
                        <label class="marca" data-caja="payment_type" data-valor="contado"><input type="checkbox" name="from_cash" value="1" @checked(old('from_cash'))> Salió de la caja</label>
            <div class="campo-grupo"><label>Proveedor</label><input class="campo" name="supplier" maxlength="120" value="{{ old('supplier') }}"></div>
            <div class="campo-grupo" id="grupo-limite"><label>Fecha límite (opcional)</label><input class="campo" type="date" name="due_date" value="{{ old('due_date') }}"></div>
            <div id="lineas"></div>
            <button type="button" class="pb" id="agregar">+ Otro ingrediente</button>
            <div class="campo-grupo"><label>Nota (opcional)</label><input class="campo" name="notes" maxlength="500" value="{{ old('notes') }}"></div>
            <div class="total-compra" id="total">₡0</div>
        </div>
        <div class="hoja-pie"><button class="pb pb-nar">Guardar compra</button></div>
    </form>
</div>

<div class="hoja-wrap" id="hoja-anular" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" method="POST">
        @csrf
        @method('PATCH')
        <div class="hoja-cab"><h2 id="titulo-anular">Anular</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            <div class="campo-grupo"><label>Motivo</label><input class="campo" name="void_reason" maxlength="255" required></div>
        </div>
        <div class="hoja-pie"><button class="pb pb-cor">Confirmar anulación</button></div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const ING = @json($datosIng), VIEJAS = @json($viejas), REABRIR = @json($reabrir), ABONO_DE = @json($abonoDe);
    const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const hc = $('#hoja-compra'), ha = $('#hoja-anular'), lineas = $('#lineas');
    let n = 0;

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));
    const abrir = (h) => { h.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => h.classList.add('abierta'), 20); };
    const cerrar = (h) => {
        h.classList.remove('abierta');
        if (!$('.hoja-wrap.abierta')) document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    };
    $$('[data-cerrar]').forEach((b) => b.onclick = () => cerrar(b.closest('.hoja-wrap')));

    function total() {
        const t = $$('.monto', lineas).reduce((s, i) => s + (+i.value || 0), 0);
        $('#total').textContent = '₡' + t.toLocaleString('es-CR');
    }

    function linea(v = {}) {
        const k = n++, d = document.createElement('div');
        d.className = 'linea';
        d.innerHTML = `<select class="campo" name="items[${k}][ingredient_id]" required></select>
            <input class="campo cant" name="items[${k}][quantity]" inputmode="decimal" placeholder="Cantidad" required>
            <input class="campo monto" name="items[${k}][total]" inputmode="numeric" placeholder="Total ₡" required>
            <button type="button" class="quitar" aria-label="Quitar">✕</button>`;
        const sel = $('select', d), cant = $('.cant', d);
        sel.add(new Option('Elija un ingrediente', ''));
        ING.forEach((i) => sel.add(new Option(i.name, i.id)));
        const unidad = () => {
            const i = ING.find((x) => x.id == sel.value);
            cant.placeholder = i ? { g: 'Kilos', ml: 'Litros', und: 'Unidades' }[i.unit] : 'Cantidad';
        };
        sel.onchange = unidad;
        sel.value = v.ingredient_id || '';
        cant.value = v.quantity || '';
        $('.monto', d).value = v.total || '';
        unidad();
        $('.monto', d).oninput = total;
        $('.quitar', d).onclick = () => { if (lineas.children.length > 1) { d.remove(); total(); } };
        lineas.append(d);
        total();
    }

    (VIEJAS.length ? VIEJAS : [{}]).forEach(linea);
    $('#agregar').onclick = () => linea();
    $('#nueva').onclick = () => abrir(hc);

    const tipo = $('#tipo');
    const credito = () => {
        const es = tipo.value === 'credito';
        $('#grupo-limite').hidden = !es;
        $('[name="due_date"]').disabled = !es;
        $('[name="supplier"]').required = es;
    };
    tipo.onchange = credito;
    credito();

    $$('[data-ver]').forEach((b) => b.onclick = () => abrir(document.getElementById(b.dataset.ver)));
    $$('[data-todo]').forEach((b) => b.onclick = () => $('.monto-abono', b.closest('form')).value = b.dataset.todo);
    $$('[data-anular]').forEach((b) => b.onclick = () => {
        $('form', ha).action = b.dataset.anular;
        $('#titulo-anular').textContent = b.dataset.titulo;
        abrir(ha);
    });

    $$('.hoja-wrap form').forEach((f) => f.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        $$('.cant', f).forEach((i) => i.value = i.value.replace(',', '.'));
        $('button:not([type="button"]):not(.cerrar)', f).disabled = true;
    });

    if (REABRIR) abrir(hc);
    const previa = ABONO_DE && document.getElementById('hoja-ver-' + ABONO_DE);
    if (previa) abrir(previa);
        const lista = $('.lista');
    const ajustar = () => {
        // Quita el espacio sobrante de abajo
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