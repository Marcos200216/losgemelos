@push('estilos')
<style>
    .hf { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 6px; }
    .hf .campo { flex: 1; min-width: 100px; min-height: 44px; padding-top: 6px; padding-bottom: 6px; }
    .hf [hidden] { display: none; }
</style>
@endpush

@if ($errors->has('mes') || $errors->has('desde') || $errors->has('hasta'))
    <div class="toasts"><div class="toast err">{{ $errors->first() }}</div></div>
@endif

<form class="hf" id="hf" method="GET" action="{{ route('payroll.index') }}">
    <input type="hidden" name="estado" value="pagos">
    <select class="campo" name="periodo" aria-label="Fechas">
        @foreach (['hoy' => 'Hoy', 'semana' => 'Semana', 'mes' => 'Mes', 'rango' => 'Rango'] as $clave => $nombre)
            <option value="{{ $clave }}" @selected($hf['periodo'] === $clave)>{{ $nombre }}</option>
        @endforeach
    </select>
    <select class="campo" name="ver" aria-label="Estado">
        @foreach (['realizados' => 'Realizados', 'anulados' => 'Anulados', 'todos' => 'Todos'] as $clave => $nombre)
            <option value="{{ $clave }}" @selected($hf['ver'] === $clave)>{{ $nombre }}</option>
        @endforeach
    </select>
    <select class="campo" name="empleado" aria-label="Empleado">
        <option value="">Todos los empleados</option>
        @foreach ($people as $p)
            <option value="{{ $p->id }}" @selected($hf['empleado'] === $p->id)>{{ $p->name }}</option>
        @endforeach
    </select>
    <input class="campo" type="month" name="mes" value="{{ $hf['mes'] }}" aria-label="Mes" @if ($hf['periodo'] !== 'mes') hidden @endif>
    <input class="campo" type="date" name="desde" value="{{ $hf['desde'] }}" aria-label="Desde" data-rango @if ($hf['periodo'] !== 'rango') hidden @endif>
    <input class="campo" type="date" name="hasta" value="{{ $hf['hasta'] }}" aria-label="Hasta" data-rango @if ($hf['periodo'] !== 'rango') hidden @endif>
    <button class="pb pb-nar" data-rango @if ($hf['periodo'] !== 'rango') hidden @endif>Ver</button>
    <a class="pb pb-borde" style="text-decoration:none" href="{{ route('payroll.export', request()->query()) }}">Excel</a>
</form>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('hf');
    form.onchange = (e) => {
        const periodo = form.elements['periodo'].value;
        if (e.target.name === 'periodo' && periodo === 'rango') {
            form.querySelectorAll('[data-rango]').forEach((el) => el.hidden = false);
            form.elements['mes'].hidden = true;
            dispatchEvent(new Event('resize'));
            return;
        }
        if (e.target.name !== 'desde' && e.target.name !== 'hasta') form.requestSubmit();
    };
})();
</script>
@endpush

@push('estilos')
<style>
    .hf-totales { display: flex; justify-content: space-around; gap: 8px; text-align: center; background: #fff; border-radius: 14px; padding: 8px; margin-bottom: 6px; }
    .hf-totales small { display: block; font-weight: 700; }
    .hf-totales strong { color: #0B4F8A; }
</style>
@endpush

<div class="hf-totales">
    @foreach ($totals as $nombre => $monto)
        <div><small>{{ $nombre }}</small><strong>{{ $plata($monto) }}</strong></div>
    @endforeach
</div>

@push('estilos')
<style>
    .hf-resumen { display: flex; gap: 6px; overflow-x: auto; margin-bottom: 6px; }
    .hf-resumen a { display: flex; align-items: center; gap: 8px; flex: none; min-height: 44px; padding: 0 16px; border-radius: 999px; background: #fff; color: #1B2A38; text-decoration: none; font-weight: 700; }
    .hf-resumen a strong { color: #0B4F8A; }
    .hf-resumen a.activo, .hf-resumen a.activo strong { background: #0B4F8A; color: #fff; }
</style>
@endpush

@if ($summary->isNotEmpty())
    <div class="hf-resumen">
        @foreach ($summary as $s)
            <a class="{{ $hf['empleado'] === $s['id'] ? 'activo' : '' }}"
                href="{{ route('payroll.index', array_merge(request()->query(), ['empleado' => $hf['empleado'] === $s['id'] ? null : $s['id']])) }}">
                {{ $s['name'] }} <strong>{{ $plata($s['total']) }}</strong>{{ $hf['empleado'] === $s['id'] ? ' ✕' : '' }}
            </a>
        @endforeach
    </div>
@endif