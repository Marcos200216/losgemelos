@extends('layouts.modulo')
@section('modulo', 'Reportes')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .rep { width: 100%; max-width: 720px; margin: 0 auto; }
    .rep-cab { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
    .rep-cab .pb { min-height: 44px; text-decoration: none; }
    .rep-cab h2 { margin: 0; font-size: 1.2rem; color: #0B4F8A; }
    .rep-filtros { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
    .rep-filtros .pb { min-height: 44px; text-decoration: none; }
    .rep-filtros .campo { width: auto; min-height: 44px; }
    .rep-filtros[hidden] { display: none; }
    .rep-resumen { display: flex; justify-content: space-around; gap: 10px; text-align: center; background: #fff; border-radius: 14px; padding: 10px; margin-bottom: 4px; }
    .rep-resumen small { display: block; }
    .rep-resumen strong { color: #0B4F8A; font-size: 1.15rem; }
    .rep-fechas { margin: 0 0 6px; text-align: center; font-size: .85rem; }
    .lista { display: grid; align-content: start; overflow-y: auto; background: #fff; border-radius: 14px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; min-height: 52px; width: 100%; text-align: left; border: 0; border-bottom: 1px solid #D6EEFC; background: transparent; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; }
    .fila:hover { background: #D6EEFC; }
    .fila strong { overflow-wrap: anywhere; }
    .fila small { grid-column: 1; }
    .fila .valor { grid-column: 2; grid-row: 1 / span 2; font-weight: 800; color: #0B4F8A; white-space: nowrap; }
    .renglon { display: flex; justify-content: space-between; gap: 16px; padding: 10px 0; border-bottom: 1px solid #D6EEFC; }
    .renglon strong { text-align: right; overflow-wrap: anywhere; }
</style>
@endpush

@section('contenido')
@php
    $ver = function ($v, $tipo) {
        if ($v === null || $v === '') return '';
        if ($tipo === 'texto') return $v;
        $signo = $v < 0 ? '−' : '';
        $n = abs((float) $v);
        return match ($tipo) {
            'dinero' => $signo . '₡' . number_format($n, 0, ',', '.'),
            'usd'    => $signo . 'US$' . number_format($n, 2),
            'pct'    => number_format($n, 1, ',', '.') . '%',
            default  => $signo . rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ','),
        };
    };

    // Columnas de la lista: [título, subtítulo, valor]
    [$colTitulo, $colSub, $colValor] = [
        'balance' => [1, [0], 3],
        'ventas'  => [0, [1, 2], 4],
        'pagos'   => [0, [1], 3],
        'compras' => [1, [0, 3], 6],
        'gastos'  => [2, [0, 1], 7],
        'insumos' => [0, [7], 2],
        'cierres' => [0, [2], 3],
        'planillas' => [1, [0, 2], 7],
    ][$reporte];
    $columnas = $tabla['columnas'];
@endphp

<div class="prod">
    <div class="rep">
        <div class="toasts">
            @if ($errors->any())<div class="toast err">{{ $errors->first() }}</div>@endif
        </div>

        <div class="rep-cab">
            <a class="pb pb-borde" href="{{ route('reports.index') }}" aria-label="Volver">←</a>
            <h2>{{ $tabla['titulo'] }}</h2>
        </div>

        <div class="rep-filtros">
            @foreach (['hoy' => 'Hoy', 'semana' => 'Semana', 'mes' => 'Mes'] as $clave => $texto)
                <a class="pb {{ $periodo === $clave ? 'pb-nar' : 'pb-borde' }}" href="{{ route('reports.show', ['reporte' => $reporte, 'periodo' => $clave]) }}">{{ $texto }}</a>
            @endforeach
            <button type="button" class="pb {{ $periodo === 'rango' ? 'pb-nar' : 'pb-borde' }}" id="ver-rango">Rango</button>
            @if (Route::has('reports.export'))
                <a class="pb pb-borde" href="{{ route('reports.export', ['reporte' => $reporte, 'periodo' => $periodo, 'desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString()]) }}">Excel</a>
            @endif
        </div>

        <form class="rep-filtros" id="rango" method="GET" action="{{ route('reports.show', $reporte) }}" @if ($periodo !== 'rango') hidden @endif>
            <input type="hidden" name="periodo" value="rango">
            <input class="campo" type="date" name="desde" value="{{ $desde->toDateString() }}" required aria-label="Desde">
            <input class="campo" type="date" name="hasta" value="{{ $hasta->toDateString() }}" required aria-label="Hasta">
            <button class="pb pb-nar">Ver</button>
        </form>

        <div class="rep-resumen">
            @foreach (array_slice($tabla['resumen'], 0, 3) as [$titulo, $valor, $tipo])
                <div><small>{{ $titulo }}</small><strong>{{ $ver($valor, $tipo) }}</strong></div>
            @endforeach
        </div>
        <p class="rep-fechas">{{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</p>

        <div class="lista">
            @forelse ($tabla['filas'] as $k => $fila)
                <button type="button" class="fila" data-abrir="detalle-{{ $k }}">
                    <strong>{{ $fila[$colTitulo] }}</strong>
                    <small>
                        @foreach ($colSub as $n)
                            {{ $columnas[$n][1] === 'numero' ? $columnas[$n][0] . ': ' : '' }}{{ $ver($fila[$n], $columnas[$n][1]) }}{{ $loop->last ? '' : ' · ' }}
                        @endforeach
                    </small>
                    <span class="valor">
                        @if ($reporte === 'cierres')
                            {{ round($fila[3]) == 0 ? 'Cuadrada' : ($fila[3] > 0 ? 'Sobran ' : 'Faltan ') . $ver(abs($fila[3]), 'dinero') }}
                        @else
                            {{ $ver($fila[$colValor], $columnas[$colValor][1]) }}{{ $reporte === 'insumos' ? ' ' . $fila[1] : '' }}
                        @endif
                    </span>
                </button>
            @empty
                <p class="nota">No hay datos en estas fechas.</p>
            @endforelse
        </div>
    </div>
</div>

@foreach ($tabla['filas'] as $k => $fila)
    <div class="hoja-wrap" id="detalle-{{ $k }}" hidden>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>{{ $fila[$colTitulo] }}</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                @foreach ($columnas as $n => [$titulo, $tipo])
                    @if ($fila[$n] !== null && $fila[$n] !== '')
                        <div class="renglon"><span>{{ $titulo }}</span><strong>{{ $ver($fila[$n], $tipo) }}</strong></div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
(() => {
    const $$ = (s) => [...document.querySelectorAll(s)];
    const lista = document.querySelector('.lista');

    const ajustar = () => {
        for (let el = lista.parentElement; el && el !== document.documentElement; el = el.parentElement) {
            el.style.paddingBottom = el.style.marginBottom = el.style.minHeight = '0';
        }
        lista.style.maxHeight = '';
        const sobra = document.documentElement.scrollHeight - innerHeight;
        if (sobra > 0) lista.style.maxHeight = Math.max(180, lista.offsetHeight - sobra - 8) + 'px';
    };

    $$('[data-abrir]').forEach((b) => b.onclick = () => {
        const h = document.getElementById(b.dataset.abrir);
        h.hidden = false;
        document.documentElement.classList.add('sin-scroll');
        setTimeout(() => h.classList.add('abierta'), 20);
    });
    $$('[data-cerrar]').forEach((b) => b.onclick = () => {
        const h = b.closest('.hoja-wrap');
        h.classList.remove('abierta');
        document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    });

    document.getElementById('ver-rango').onclick = () => {
        const f = document.getElementById('rango');
        f.hidden = !f.hidden;
        ajustar();
    };
    addEventListener('resize', ajustar);
    addEventListener('load', ajustar);
    ajustar();
})();
</script>
@endpush