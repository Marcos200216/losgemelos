@extends('layouts.modulo')
@section('modulo', 'Planillas')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.gris { border-left-color: #F58220; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .general { display: flex; align-items: center; gap: 10px; margin-bottom: 6px; font-weight: 700; }
    .general .campo { flex: 1; min-width: 0; min-height: 44px; padding-top: 6px; padding-bottom: 6px; }
    .filtros { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin-bottom: 6px; }
    .filtro { display: flex; align-items: center; justify-content: center; min-height: 44px; border-radius: 999px; background: #D6EEFC; color: #0B4F8A; font-weight: 800; text-decoration: none; }
    .filtro.activo { background: #0B4F8A; color: #fff; }
    .prod .acciones { margin-top: 0; margin-bottom: 6px; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); transition: transform .15s, box-shadow .15s; animation: subir .3s ease both; }
    .fila:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila strong, .fila small { overflow-wrap: anywhere; }
    .fila small { grid-column: 1; }
    .etq { grid-column: 2; grid-row: 1 / 3; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .marca { display: flex; align-items: center; gap: 10px; min-height: 44px; font-weight: 700; }
    .marca[hidden] { display: none; }
    .marca input { width: 22px; height: 22px; }
    .detalle { margin: 0 0 12px; }
    .detalle div { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; border-bottom: 1px solid #D6EEFC; }
    .detalle strong { text-align: right; overflow-wrap: anywhere; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
</style>
@endpush

@section('contenido')
@php
    $formulario = old('formulario');
    $de = fn ($f, $campo, $defecto = '') => $formulario === $f ? old($campo, $defecto) : $defecto;
    $editando = $de('empleado', 'employee_id');
    $anulando = $de('anular', 'advance_id');
    $plata = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $metodos = ['cash' => 'Efectivo', 'sinpe' => 'SINPE', 'transfer' => 'Transferencia'];
@endphp

<div class="prod">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
    </div>

    <div class="resumen">
        <div class="dato"><small>Empleados activos</small><strong>{{ $activeCount }}</strong></div>
        <div class="dato gris"><small>Vales pendientes</small><strong>{{ $plata($pendingTotal) }}</strong></div>
    </div>

    <form class="general" id="form-general" method="POST" action="{{ route('payroll.frequency') }}">
        @csrf
        @method('PUT')
        <span>Pago general</span>
        <select class="campo" name="payroll_frequency" aria-label="Forma de pago general">
            @foreach ($frequencies as $clave => $nombre)
                <option value="{{ $clave }}" @selected($general === $clave)>{{ $nombre }}</option>
            @endforeach
        </select>
    </form>

    <nav class="filtros">
              @foreach (['activos' => 'Activos', 'vales' => 'Vales', 'pagos' => 'Pagos', 'inactivos' => 'Inactivos'] as $clave => $nombre)
            <a class="filtro {{ $filter === $clave ? 'activo' : '' }}" href="{{ route('payroll.index', ['estado' => $clave]) }}">{{ $nombre }}</a>
        @endforeach
    </nav>

    <div class="acciones acciones-solo">
        @if ($filter === 'vales')
            <button type="button" class="pb pb-nar pb-fab" id="nuevo-vale">+ Dar vale</button>
                @elseif ($filter !== 'pagos')
            <button type="button" class="pb pb-nar pb-fab" id="nuevo">+ Nuevo empleado</button>
        @endif
    </div>

    @if ($filter === 'pagos')
        @include('planillas.historial-filtros')
    @endif

    <div class="lista">
        @if ($filter === 'vales')
            @forelse ($advances as $a)
                <button type="button" class="fila fila-vale"
                    data-id="{{ $a->id }}"
                    data-empleado="{{ $a->employee->name }}"
                    data-fecha="{{ $a->given_at->format('d/m/Y') }}"
                    data-monto="{{ $plata($a->amount) }}"
                    data-falta="{{ $plata($a->left) }}"
                    data-cuota="{{ $a->installment ? $plata($a->installment) : 'Todo junto' }}"
                    data-metodo="{{ $metodos[$a->method] ?? '' }}{{ $a->cash_session_id ? ' (de la caja)' : '' }}"
                    data-motivo="{{ $a->reason }}"
                    data-url="{{ route('payroll.advances.void', $a) }}">
                    <strong>{{ $a->employee->name }}</strong>
                    <small>{{ $a->given_at->format('d/m/Y') }} · {{ $a->reason }}</small>
                    <span class="etq">{{ $plata($a->left) }}</span>
                </button>
            @empty
                <div class="vacio"><h3>No hay vales pendientes</h3></div>
            @endforelse
                    @elseif ($filter === 'pagos')
            @include('planillas.historial-lista')
        @else
                       @forelse ($employees as $e)
                <div class="par">
                    <button type="button" class="fila fila-empleado"
                        data-id="{{ $e->id }}"
                        data-name="{{ $e->name }}"
                        data-position="{{ $e->position }}"
                        data-frequency="{{ $e->pay_frequency }}"
                        data-amount="{{ (int) $e->amount }}"
                        data-activo="{{ $e->is_active ? '1' : '0' }}"
                        data-url="{{ route('payroll.employees.update', $e) }}"
                        data-estado="{{ route('payroll.employees.toggle', $e) }}">
                        <strong>{{ $e->name }}</strong>
                        <small>{{ $e->position ?: 'Sin puesto' }} · {{ $frequencies[$e->pay_frequency] ?? '' }}{{ ($pending[$e->id] ?? 0) > 0 ? ' · Vales ' . $plata($pending[$e->id]) : '' }}</small>
                        <span class="etq">{{ $plata($e->amount) }}</span>
                    </button>
                    @if ($d = $payData[$e->id] ?? null)
                        <button type="button" class="pb {{ $d['paid'] ? 'pb-borde' : 'pb-nar' }} btn-pagar"
                            data-id="{{ $e->id }}"
                            data-name="{{ $e->name }}"
                            data-frequency="{{ $e->pay_frequency }}"
                            data-rate="{{ (int) $e->amount }}"
                            data-start="{{ $d['start'] }}"
                            data-end="{{ $d['end'] }}"
                            data-due="{{ $d['due'] }}">{{ $d['paid'] ? 'Pagado ✓' : 'Pagar' }}</button>
                    @endif
                </div>
            @empty
                <div class="vacio"><h3>No hay empleados para mostrar</h3></div>
            @endforelse
        @endif
    </div>
</div>

{{-- Empleado --}}
<div class="hoja-wrap" id="hoja-empleado" data-reabrir="{{ $errors->any() && $formulario === 'empleado' ? '1' : '0' }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" id="form-empleado" method="POST"
        action="{{ $editando ? route('payroll.employees.update', $editando) : route('payroll.employees.store') }}"
        data-nuevo="{{ route('payroll.employees.store') }}"
        data-general="{{ $general }}">
        @csrf
        <input type="hidden" name="_method" value="PUT" @disabled(! $editando)>
        <input type="hidden" name="formulario" value="empleado">
        <input type="hidden" name="employee_id" value="{{ $editando }}">
        <div class="hoja-cab"><h2 id="titulo">{{ $editando ? 'Editar empleado' : 'Nuevo empleado' }}</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->any() && $formulario === 'empleado')
                <div class="errores">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <div class="campo-grupo"><label>Nombre</label><input class="campo" name="name" maxlength="100" value="{{ $de('empleado', 'name') }}" required></div>
            <div class="campo-grupo"><label>Puesto (opcional)</label><input class="campo" name="position" maxlength="60" value="{{ $de('empleado', 'position') }}"></div>
            <div class="campo-grupo"><label>Se le paga</label>
                <select class="campo" name="pay_frequency">
                    @foreach ($frequencies as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($de('empleado', 'pay_frequency', $general) === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo-grupo"><label id="etiqueta-monto">Monto ₡</label><input class="campo" type="number" name="amount" min="1" step="1" inputmode="numeric" value="{{ $de('empleado', 'amount') }}" required></div>
        </div>
        <div class="hoja-pie">
            <button class="pb pb-nar">Guardar</button>
            <button type="button" class="pb pb-borde" id="btn-vale" hidden>Dar vale</button>
            <button class="pb pb-cor" form="form-estado" id="btn-estado" @if (! $editando) hidden @endif>Cambiar estado</button>
        </div>
    </form>
</div>

<form id="form-estado" method="POST" action="{{ $editando ? route('payroll.employees.toggle', $editando) : '' }}">
    @csrf
    @method('PATCH')
</form>

{{-- Nuevo vale --}}
<div class="hoja-wrap" id="hoja-vale" data-reabrir="{{ $errors->any() && $formulario === 'vale' ? '1' : '0' }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" id="form-vale" method="POST" action="{{ route('payroll.advances.store') }}">
        @csrf
        <input type="hidden" name="formulario" value="vale">
        <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <div class="hoja-cab"><h2>Dar vale</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->any() && $formulario === 'vale')
                <div class="errores">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <div class="campo-grupo"><label>Empleado</label>
                <select class="campo" name="employee_id" required>
                    <option value="">Elegir</option>
                    @foreach ($options as $o)
                        <option value="{{ $o->id }}" @selected((string) $de('vale', 'employee_id') === (string) $o->id)>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo-grupo"><label>Monto ₡</label><input class="campo" type="number" name="amount" min="1" step="1" inputmode="numeric" value="{{ $de('vale', 'amount') }}" required></div>
            <div class="campo-grupo"><label>Motivo</label><input class="campo" name="reason" maxlength="200" value="{{ $de('vale', 'reason') }}" required></div>
            <div class="campo-grupo"><label>Se entrega en</label>
                <select class="campo" name="method">
                    @foreach ($metodos as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($de('vale', 'method', 'cash') === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <label class="marca" id="de-caja">
                <input type="checkbox" name="from_cash" value="1" @checked($formulario !== 'vale' || old('from_cash'))> Salió de la caja
            </label>
            <div class="campo-grupo"><label>Rebajar por pago ₡ (vacío = todo)</label><input class="campo" type="number" name="installment" min="1" step="1" inputmode="numeric" value="{{ $de('vale', 'installment') }}"></div>
        </div>
        <div class="hoja-pie">
            <button class="pb pb-nar">Guardar vale</button>
        </div>
    </form>
</div>

{{-- Detalle del vale --}}
<div class="hoja-wrap" id="hoja-detalle" data-reabrir="{{ $errors->any() && $formulario === 'anular' ? $anulando : '' }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" id="form-anular" method="POST" action="{{ $anulando ? route('payroll.advances.void', $anulando) : '' }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="formulario" value="anular">
        <input type="hidden" name="advance_id" value="{{ $anulando }}">
        <div class="hoja-cab"><h2>Vale</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->any() && $formulario === 'anular')
                <div class="errores">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <div class="detalle">
                @foreach (['empleado' => 'Empleado', 'fecha' => 'Fecha', 'monto' => 'Monto', 'falta' => 'Falta rebajar', 'cuota' => 'Rebajo por pago', 'metodo' => 'Entregado en', 'motivo' => 'Motivo', 'anulado' => 'Anulado por'] as $clave => $nombre)
                    <div><span>{{ $nombre }}</span><strong data-dato="{{ $clave }}"></strong></div>
                @endforeach
            </div>
            <div class="campo-grupo"><label>Motivo de anulación</label><input class="campo" name="void_reason" maxlength="200" value="{{ $de('anular', 'void_reason') }}" required></div>
        </div>
        <div class="hoja-pie">
            <button class="pb pb-cor">Anular vale</button>
        </div>
    </form>
</div>
@include('planillas.pagar')
@include('planillas.historial')
@endsection

@push('scripts')
<script>
(() => {
    const $ = (s) => document.querySelector(s), $$ = (s) => [...document.querySelectorAll(s)];
    const hoja = $('#hoja-empleado'), form = $('#form-empleado'), estado = $('#form-estado'), boton = $('#btn-estado');
    const hojaVale = $('#hoja-vale'), formVale = $('#form-vale'), botonVale = $('#btn-vale');
    const hojaDetalle = $('#hoja-detalle'), formAnular = $('#form-anular');
    const general = $('#form-general'), frecuencia = form.elements['pay_frequency'];
    const montos = { day: 'Pago por día ₡', week: 'Salario por semana ₡', biweek: 'Salario por quincena ₡', month: 'Salario por mes ₡' };

    const rotular = () => { $('#etiqueta-monto').textContent = montos[frecuencia.value]; };
    const deCaja = () => { $('#de-caja').hidden = formVale.elements['method'].value !== 'cash'; };
    const abrir = (h) => { h.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => h.classList.add('abierta'), 20); };
    const cerrar = (h) => {
        h.classList.remove('abierta');
        document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    };

    function preparar(d) {
        const editar = Boolean(d.id);
        form.action = editar ? d.url : form.dataset.nuevo;
        form.elements['_method'].disabled = !editar;
        form.elements['employee_id'].value = d.id || '';
        form.elements['name'].value = d.name || '';
        form.elements['position'].value = d.position || '';
        frecuencia.value = d.frequency || form.dataset.general;
        form.elements['amount'].value = d.amount || '';
        form.querySelector('.errores')?.remove();
        $('#titulo').textContent = editar ? 'Editar empleado' : 'Nuevo empleado';
        boton.hidden = !editar;
        boton.textContent = d.activo === '1' ? 'Desactivar' : 'Activar';
        botonVale.hidden = !(editar && d.activo === '1');
        estado.action = editar ? d.estado : '';
        rotular();
        abrir(hoja);
    }

    function darVale(empleado) {
        formVale.querySelector('.errores')?.remove();
        ['amount', 'reason', 'installment'].forEach((n) => formVale.elements[n].value = '');
        formVale.elements['employee_id'].value = empleado || '';
        formVale.elements['method'].value = 'cash';
        formVale.elements['from_cash'].checked = true;
        deCaja();
        abrir(hojaVale);
    }

    function verVale(d) {
        formAnular.action = d.url;
        formAnular.elements['advance_id'].value = d.id;
        $$('[data-dato]').forEach((el) => {
            el.textContent = d[el.dataset.dato] || '';
            el.parentElement.hidden = !d[el.dataset.dato];
        });
        const anulado = Boolean(d.anulado);
        formAnular.elements['void_reason'].closest('.campo-grupo').hidden = anulado;
        formAnular.elements['void_reason'].disabled = anulado;
        formAnular.querySelector('.hoja-pie').hidden = anulado;
        abrir(hojaDetalle);
    }

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));
    if ($('#nuevo')) $('#nuevo').onclick = () => preparar({});
    if ($('#nuevo-vale')) $('#nuevo-vale').onclick = () => darVale('');
    botonVale.onclick = () => {
        const id = form.elements['employee_id'].value;
        hoja.classList.remove('abierta');
        hoja.hidden = true;
        darVale(id);
    };
    $$('.fila-empleado').forEach((f) => f.onclick = () => preparar(f.dataset));
    $$('.fila-vale').forEach((f) => f.onclick = () => {
        formAnular.querySelector('.errores')?.remove();
        formAnular.elements['void_reason'].value = '';
        verVale(f.dataset);
    });
    $$('[data-cerrar]').forEach((b) => b.onclick = () => cerrar(b.closest('.hoja-wrap')));
    frecuencia.onchange = rotular;
    formVale.elements['method'].onchange = deCaja;
    general.elements['payroll_frequency'].onchange = () => general.requestSubmit();

    if (hoja.dataset.reabrir === '1') { rotular(); botonVale.hidden = true; abrir(hoja); }
    if (hojaVale.dataset.reabrir === '1') { deCaja(); abrir(hojaVale); }
    const fallido = $$('.fila-vale').find((f) => f.dataset.id === hojaDetalle.dataset.reabrir);
    if (fallido) verVale(fallido.dataset);

    [form, estado, general, formVale, formAnular].forEach((f) => f.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        if (e.submitter) e.submitter.disabled = true;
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