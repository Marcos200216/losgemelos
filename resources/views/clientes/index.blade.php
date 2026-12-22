@extends('layouts.modulo')
@section('modulo', 'Clientes')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.gris { border-left-color: #F58220; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .buscar { display: flex; gap: 8px; margin-bottom: 6px; }
    .buscar .campo { flex: 1; min-width: 0; }
    .buscar .campo, .buscar .pb { min-height: 44px; padding-top: 6px; padding-bottom: 6px; }
    .filtros { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-bottom: 6px; }
    .filtro { display: flex; align-items: center; justify-content: center; min-height: 44px; border-radius: 999px; background: #D6EEFC; color: #0B4F8A; font-weight: 800; text-decoration: none; }
    .filtro.activo { background: #0B4F8A; color: #fff; }
    .prod .acciones { margin-top: 0; margin-bottom: 6px; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); transition: transform .15s, box-shadow .15s; animation: subir .3s ease both; }
    .fila:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila strong, .fila small { overflow-wrap: anywhere; }
    .fila small { grid-column: 1; }
    .etq { grid-column: 2; grid-row: 1 / 3; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .marca { display: flex; align-items: center; gap: 10px; min-height: 44px; font-weight: 700; }
    .marca[hidden] { display: none; }
    .marca input { width: 22px; height: 22px; }
    .paginas { display: flex; gap: 10px; justify-content: center; margin: 8px 0 0; }
    @media (max-width: 699px) { .paginas { padding-bottom: 68px; } }
</style>
@endpush

@section('contenido')
@php
    $esAdmin = auth()->user()->role === 'admin';
    $editando = old('client_id');
    $duplicado = $errors->has('duplicado');
@endphp

<div class="prod">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
    </div>

    <div class="resumen">
        <div class="dato"><small>Activos</small><strong>{{ $activeCount }}</strong></div>
        <div class="dato gris"><small>Inactivos</small><strong>{{ $inactiveCount }}</strong></div>
    </div>

    <form class="buscar" method="GET" action="{{ route('clients.index') }}">
        <input type="hidden" name="estado" value="{{ $filter }}">
        <input class="campo" type="search" name="q" value="{{ $search }}" placeholder="Buscar nombre o teléfono">
        <button class="pb pb-nar">Buscar</button>
    </form>

    <nav class="filtros">
        @foreach (['activos' => 'Activos', 'inactivos' => 'Inactivos'] as $clave => $nombre)
            <a class="filtro {{ $filter === $clave ? 'activo' : '' }}" href="{{ route('clients.index', ['estado' => $clave, 'q' => $search]) }}">{{ $nombre }}</a>
        @endforeach
    </nav>

    <div class="acciones acciones-solo">
        <button type="button" class="pb pb-nar pb-fab" id="nuevo">+ Nuevo cliente</button>
    </div>

    <div class="lista">
        @forelse ($clients as $c)
            <button type="button" class="fila"
                data-id="{{ $c->id }}"
                data-name="{{ $c->name }}"
                data-phone="{{ $c->phone }}"
                data-note="{{ $c->note }}"
                data-limit="{{ $esAdmin && $c->credit_limit !== null ? (int) $c->credit_limit : '' }}"
                data-activo="{{ $c->is_active ? '1' : '0' }}"
                data-url="{{ route('clients.update', $c) }}"
                data-estado="{{ route('clients.toggle', $c) }}">
                <strong>{{ $c->name }}</strong>
                <small>{{ $c->phone ?: 'Sin teléfono' }}{{ $c->note ? ' · ' . $c->note : '' }}</small>
                @if ($esAdmin && $c->credit_limit !== null)
                    <span class="etq">Límite ₡{{ number_format((float) $c->credit_limit, 0, ',', '.') }}</span>
                @endif
            </button>
        @empty
            <div class="vacio"><h3>No hay clientes para mostrar</h3></div>
        @endforelse
    </div>

    <div class="paginas">
        @if ($clients->previousPageUrl())<a class="pb pb-nar" href="{{ $clients->previousPageUrl() }}">Anterior</a>@endif
        @if ($clients->nextPageUrl())<a class="pb pb-nar" href="{{ $clients->nextPageUrl() }}">Siguiente</a>@endif
    </div>
</div>

<div class="hoja-wrap" id="hoja-cliente" data-reabrir="{{ $errors->any() ? '1' : '0' }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" id="form-cliente" method="POST"
        action="{{ $editando ? route('clients.update', $editando) : route('clients.store') }}"
        data-nuevo="{{ route('clients.store') }}">
        @csrf
        <input type="hidden" name="_method" value="PUT" @disabled(! $editando)>
        <input type="hidden" name="client_id" value="{{ $editando }}">
        <div class="hoja-cab"><h2 id="titulo">{{ $editando ? 'Editar cliente' : 'Nuevo cliente' }}</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->any())
                <div class="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
            <label class="marca" id="confirmar" @if (! $duplicado) hidden @endif>
                <input type="checkbox" name="confirmar" value="1"> Guardar de todas formas
            </label>
            <div class="campo-grupo"><label>Nombre</label><input class="campo" name="name" maxlength="120" value="{{ old('name') }}" required></div>
            <div class="campo-grupo"><label>Teléfono (opcional)</label><input class="campo" type="tel" name="phone" maxlength="20" inputmode="tel" value="{{ old('phone') }}"></div>
            <div class="campo-grupo"><label>Nota (opcional)</label><input class="campo" name="note" maxlength="255" value="{{ old('note') }}"></div>
            @if ($esAdmin)
                <div class="campo-grupo"><label>Límite de crédito ₡ (vacío = sin límite)</label><input class="campo" type="number" name="credit_limit" min="0" step="1" inputmode="numeric" value="{{ old('credit_limit') }}"></div>
            @endif
        </div>
        <div class="hoja-pie">
            <button class="pb pb-nar">Guardar</button>
            <button class="pb pb-cor" form="form-estado" id="btn-estado" @if (! $editando) hidden @endif>Cambiar estado</button>
        </div>
    </form>
</div>

<form id="form-estado" method="POST" action="{{ $editando ? route('clients.toggle', $editando) : '' }}">
    @csrf
    @method('PATCH')
</form>
@endsection

@push('scripts')
<script>
(() => {
    const $ = (s) => document.querySelector(s), $$ = (s) => [...document.querySelectorAll(s)];
    const hoja = $('#hoja-cliente'), form = $('#form-cliente'), estado = $('#form-estado'), boton = $('#btn-estado');

    const abrir = () => { hoja.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => hoja.classList.add('abierta'), 20); };
    const cerrar = () => {
        hoja.classList.remove('abierta');
        document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => hoja.hidden = true, 320);
    };

    function preparar(d) {
        const editar = Boolean(d.id);
        form.action = editar ? d.url : form.dataset.nuevo;
        form.elements['_method'].disabled = !editar;
        form.elements['client_id'].value = d.id || '';
        form.elements['name'].value = d.name || '';
        form.elements['phone'].value = d.phone || '';
        form.elements['note'].value = d.note || '';
        if (form.elements['credit_limit']) form.elements['credit_limit'].value = d.limit || '';
        form.elements['confirmar'].checked = false;
        $('#confirmar').hidden = true;
        form.querySelector('.errores')?.remove();
        $('#titulo').textContent = editar ? 'Editar cliente' : 'Nuevo cliente';
        boton.hidden = !editar;
        boton.textContent = d.activo === '1' ? 'Desactivar' : 'Activar';
        estado.action = editar ? d.estado : '';
        abrir();
    }

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));
    $('#nuevo').onclick = () => preparar({});
    $$('.fila').forEach((f) => f.onclick = () => preparar(f.dataset));
    $$('[data-cerrar]').forEach((b) => b.onclick = cerrar);
    if (hoja.dataset.reabrir === '1') abrir();

    [form, estado].forEach((f) => f.onsubmit = (e) => {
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