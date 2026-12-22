@extends('layouts.modulo')
@section('modulo', 'Inventario')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .resumen { display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 10px; margin-bottom: 8px; }
    .dato { background: #fff; border-radius: 16px; padding: 8px 14px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; }
    .dato.bajo { border-left-color: #FFC400; }
    .dato.cero { border-left-color: #E8503A; }
    .dato.plata { border-left-color: #7AB317; }
    .dato small { display: block; font-weight: 700; }
    .dato strong { font-size: 1.15rem; color: #0B4F8A; }
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; min-height: 52px; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); animation: subir .3s ease both; }
    .fila:hover { box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .etq { display: inline-block; justify-self: end; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .etq.bajo { background: #fff3c4; color: #6b5200; }
    .etq.cero { background: #fdecea; color: #a3281a; }
    .renglon { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 2px solid #D6EEFC; }
    .hoja-cuerpo form { margin-bottom: 14px; }
    .hoja-cuerpo form .pb { width: 100%; margin-top: 10px; }
    .modos { display: flex; gap: 8px; margin-bottom: 12px; }
    .modos .pb { flex: 1; min-height: 44px; }
</style>
@endpush

@section('contenido')
@php
    $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
    $tipos = ['purchase' => 'Compra', 'sale' => 'Venta', 'void' => 'Anulación', 'waste' => 'Merma', 'adjustment' => 'Conteo'];
@endphp

<div class="prod" id="inventario">
    @if (session('ok'))
        <div class="toasts"><div class="toast ok">{{ session('ok') }}</div></div>
    @endif

    <div class="resumen">
        <div class="dato"><small>Insumos</small><strong>{{ $total }}</strong></div>
        <div class="dato bajo"><small>Bajo mínimo</small><strong>{{ $low }}</strong></div>
        <div class="dato cero"><small>Agotados</small><strong>{{ $out }}</strong></div>
        @if ($isAdmin)
            <div class="dato plata"><small>Valor</small><strong>₡{{ number_format($value, 0, ',', '.') }}</strong></div>
        @endif
    </div>

    <div class="acciones">
        <div class="buscar"><input type="search" id="buscar" placeholder="Buscar ingrediente" style="padding-left:16px" autocomplete="off"></div>
                <button type="button" class="pb pb-nar" data-abrir-ventana>Inventario</button>
    </div>

    <div class="chips">
        <button type="button" class="chip activo" data-estado="">Todos</button>
        <button type="button" class="chip" data-estado="bajo">Bajo mínimo</button>
        <button type="button" class="chip" data-estado="cero">Agotados</button>
    </div>

    <div class="lista">
        @forelse ($ingredients as $i)
            @php $estado = $i->stock <= 0 ? 'cero' : ($i->isLow() ? 'bajo' : 'ok'); @endphp
            <button type="button" class="fila" data-ver="insumo-{{ $i->id }}" data-tipo="{{ $estado }}" data-texto="{{ $i->name }}">
                <strong>{{ $i->name }}</strong>
                <strong>{{ $num($i->stock) }} {{ $i->unit }}</strong>
                <small>Mínimo: {{ $num($i->min_stock) }} {{ $i->unit }}</small>
                <span class="etq {{ $estado }}">{{ ['cero' => 'Agotado', 'bajo' => 'Bajo', 'ok' => 'Bien'][$estado] }}</span>
            </button>
        @empty
            <div class="vacio"><h3>No hay ingredientes activos</h3></div>
        @endforelse
        <p class="nota" id="sin-resultados" hidden>No hay coincidencias.</p>
    </div>
</div>

@foreach ($ingredients as $i)
    @php $mio = old('ingredient_id') == $i->id; @endphp
    <div class="hoja-wrap" id="insumo-{{ $i->id }}" hidden @if ($mio) data-abrir @endif>
        <div class="hoja-fondo" data-cerrar></div>
        <div class="hoja">
            <div class="hoja-cab"><h2>{{ $i->name }}</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
            <div class="hoja-cuerpo">
                <p>Hay <strong>{{ $num($i->stock) }} {{ $i->unit }}</strong>
                    @if ($isAdmin)
                        · vale ₡{{ number_format(max(0, $i->stock) * $i->cost, 0, ',', '.') }}
                    @endif
                </p>

                @if ($mio && $errors->any())
                    <p class="errores">{{ $errors->first() }}</p>
                @endif

                @php $merma = $mio && old('reason') !== null; @endphp
                <div class="modos">
                    <button type="button" class="pb {{ $merma ? 'pb-borde' : 'pb-nar' }}" data-modo="conteo">Conteo</button>
                    <button type="button" class="pb {{ $merma ? 'pb-nar' : 'pb-borde' }}" data-modo="merma">Merma</button>
                </div>

                <form method="POST" action="{{ route('inventory.count', $i) }}" data-form="conteo" @if ($merma) hidden @endif>
                    @csrf
                    <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <input type="hidden" name="ingredient_id" value="{{ $i->id }}">
                    <div class="campo-grupo"><label>¿Cuánto hay? ({{ $i->unit }})</label><input class="campo" type="number" name="quantity" min="0" step="0.001" inputmode="decimal" value="{{ $mio && ! $merma ? old('quantity') : '' }}" required></div>
                    <div class="campo-grupo"><label>Nota (opcional)</label><input class="campo" name="notes" maxlength="255"></div>
                    <button class="pb pb-nar">Guardar conteo</button>
                </form>

                <form method="POST" action="{{ route('inventory.waste', $i) }}" data-form="merma" @if (! $merma) hidden @endif>
                    @csrf
                    <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <input type="hidden" name="ingredient_id" value="{{ $i->id }}">
                    <div class="campo-grupo"><label>¿Cuánto se perdió? ({{ $i->unit }})</label><input class="campo" type="number" name="quantity" min="0.001" step="0.001" inputmode="decimal" value="{{ $merma ? old('quantity') : '' }}" required></div>
                    <div class="campo-grupo"><label>Motivo</label>
                        <select class="campo" name="reason" required>
                            <option value="">Elegí…</option>
                            @foreach (['Vencido', 'Dañado', 'Derramado', 'Otro'] as $r)
                                <option @selected($merma && old('reason') === $r)>{{ $r }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo-grupo"><label>Detalle (obligatorio si es Otro)</label><input class="campo" name="notes" maxlength="200" value="{{ $merma ? old('notes') : '' }}"></div>
                    <button class="pb pb-cor">Registrar merma</button>
                </form>

                <h3>Últimos movimientos</h3>
                @forelse ($i->movements as $m)
                    <div class="renglon">
                        <span>{{ $tipos[$m->type] ?? $m->type }} · {{ $m->created_at->format('d/m g:i a') }}<br><small>{{ $m->user?->name }} {{ $m->notes ? '· ' . $m->notes : '' }}</small></span>
                        <strong>{{ $m->quantity > 0 ? '+' : '' }}{{ $num($m->quantity) }}</strong>
                    </div>
                @empty
                    <p class="nota">Sin movimientos todavía.</p>
                @endforelse
            </div>
        </div>
    </div>
@endforeach
@endsection
@include('inventario.ventana')
@push('scripts')
<script>
(() => {
    const lista = document.querySelector('#inventario .lista');
    const buscar = document.getElementById('buscar');
    let estado = '';

    const filtrar = () => {
        const texto = buscar.value.trim().toLowerCase();
        let visibles = 0;
        lista.querySelectorAll('.fila').forEach(f => {
            const si = (!estado || f.dataset.tipo === estado) && f.dataset.texto.toLowerCase().includes(texto);
            f.style.display = si ? '' : 'none';
            if (si) visibles++;
        });
        document.getElementById('sin-resultados').hidden = visibles > 0 || !lista.querySelector('.fila');
    };
    buscar.addEventListener('input', filtrar);
    document.querySelectorAll('#inventario .chip').forEach(c => c.addEventListener('click', () => {
        document.querySelectorAll('#inventario .chip').forEach(x => x.classList.toggle('activo', x === c));
        estado = c.dataset.estado;
        filtrar();
    }));

    const abrir = hoja => {
        hoja.hidden = false;
        requestAnimationFrame(() => requestAnimationFrame(() => hoja.classList.add('abierta')));
    };
    const cerrar = hoja => {
        hoja.classList.remove('abierta');
        setTimeout(() => hoja.hidden = true, 250);
    };
    lista.querySelectorAll('.fila').forEach(f => f.addEventListener('click', () => abrir(document.getElementById(f.dataset.ver))));

    document.querySelectorAll('[id^="insumo-"]').forEach(hoja => {
        hoja.querySelectorAll('[data-cerrar]').forEach(b => b.addEventListener('click', () => cerrar(hoja)));
        hoja.querySelectorAll('[data-modo]').forEach(b => b.addEventListener('click', () => {
            hoja.querySelectorAll('[data-modo]').forEach(x => {
                x.classList.toggle('pb-nar', x === b);
                x.classList.toggle('pb-borde', x !== b);
            });
            hoja.querySelectorAll('[data-form]').forEach(f => f.hidden = f.dataset.form !== b.dataset.modo);
        }));
        hoja.querySelectorAll('form').forEach(f => f.addEventListener('submit', e => {
            if (!navigator.onLine) {
                e.preventDefault();
                alert('Sin internet. Tus datos siguen aquí, intentá de nuevo.');
                return;
            }
            f.querySelector('button').disabled = true;
        }));
        if (hoja.hasAttribute('data-abrir')) abrir(hoja);
    });

    const aviso = document.querySelector('#inventario .toasts');
    if (aviso) setTimeout(() => aviso.remove(), 3000);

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