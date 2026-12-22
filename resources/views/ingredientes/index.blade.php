@extends('layouts.modulo')
@section('modulo', 'Ingredientes y recetas')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .campo-grupo > label.sw-label { display: flex; align-items: center; gap: 12px; min-height: 44px; }
    .letra { font-weight: 800; font-size: 1.5rem; color: #0B4F8A; }
    .bajo { background: #FFC400; color: #1B2A38; }
    .resumen { margin: 12px 0 0; padding: 14px; border-radius: 16px; background: #D6EEFC; font-weight: 800; }
    .unidad { min-width: 34px; font-weight: 800; color: #0B4F8A; }
    .var-fila select { flex: 1 1 180px; min-width: 0; }
    .var-fila input.campo { flex: 0 0 110px; width: 110px; }
    .titulo-prod { margin: 18px 0 8px; color: #0B4F8A; }
</style>
@endpush

@section('contenido')
@php
    $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.');
    $crc = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');
    $viejoForm = (string) old('_form', '');
    $enRecetas = request('tab') === 'recetas' || str_starts_with($viejoForm, 'receta');

    $datosIng = [];
    foreach ($ingredientes as $i) {
        $div = $i->unit === 'und' ? 1 : 1000;
        $datosIng[$i->id] = [
            'name' => $i->name, 'unit' => $i->unit, 'stock' => $num($i->stock),
            'min_stock' => $num($i->min_stock), 'cost_ref' => $num((float) $i->cost * $div),
            'cost' => (float) $i->cost, 'activo' => (bool) $i->is_active,
            'accion' => route('ingredients.update', $i), 'eliminar' => route('ingredients.destroy', $i),
        ];
    }

    $datosRec = [];
    foreach ($productos as $p) {
        foreach ($p->variants as $v) {
            $datosRec[$v->id] = [
                'titulo' => $p->name . ' · ' . $v->name, 'precio' => (float) $v->price,
                'accion' => route('recipes.update', $v),
                'items' => $v->recipeItems->map(fn ($r) => [
                    'ingredient_id' => $r->ingredient_id, 'quantity' => $num($r->quantity),
                ])->values()->all(),
            ];
        }
    }
    $viejo = old();
@endphp

<div class="prod">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
        @if (session('error'))<div class="toast err">{{ session('error') }}</div>@endif
    </div>

    <div class="tabs" data-activa="{{ $enRecetas ? 'categorias' : 'x' }}">
        <span class="tab-indicador"></span>
        <button type="button" class="tab" data-tab="0" aria-selected="{{ $enRecetas ? 'false' : 'true' }}">Ingredientes</button>
        <button type="button" class="tab" data-tab="1" aria-selected="{{ $enRecetas ? 'true' : 'false' }}">Recetas</button>
    </div>

    <section class="panel" @if ($enRecetas) hidden @endif>
        <div class="acciones acciones-solo">
            <button type="button" class="pb pb-nar pb-fab" data-ing="">+ Nuevo ingrediente</button>
        </div>
        <div class="grid">
            @forelse ($ingredientes as $i)
                <article class="tarjeta {{ $i->is_active ? '' : 'inactiva' }}" style="--i: {{ $loop->index }}">
                    <button type="button" class="tarjeta-cuerpo" data-ing="{{ $i->id }}">
                        <span class="icono letra">{{ mb_strtoupper(mb_substr($i->name, 0, 1)) }}</span>
                        <span class="info">
                            <strong>{{ $i->name }}</strong>
                            <span class="precio">{{ $num($i->stock) }} {{ $i->unit }}</span>
                            <small>Mínimo {{ $num($i->min_stock) }} {{ $i->unit }}</small>
                            @if ($i->is_active && $i->isLow())<span class="insignia bajo">Poco stock</span>@endif
                        </span>
                    </button>
                    <form class="sw-form" method="POST" action="{{ route('ingredients.toggle', $i) }}">
                        @csrf @method('PATCH')
                        <button class="sw {{ $i->is_active ? 'on' : '' }}" aria-label="Activar o desactivar"><span></span></button>
                    </form>
                </article>
            @empty
                <div class="vacio"><h3>Todavía no hay ingredientes</h3><p>Crea el primero.</p></div>
            @endforelse
        </div>
    </section>

    <section class="panel" @unless ($enRecetas) hidden @endunless>
        @forelse ($productos as $p)
            <h3 class="titulo-prod">{{ $p->name }}</h3>
            <div class="grid">
                @foreach ($p->variants as $v)
                    @php $costo = $v->recipeCost(); @endphp
                    <article class="tarjeta">
                        <button type="button" class="tarjeta-cuerpo" data-rec="{{ $v->id }}">
                            <span class="info">
                                <strong>{{ $v->name }}</strong>
                                <span class="precio">Se vende a {{ $crc($v->price) }}</span>
                                @if ($v->recipeItems->isEmpty())
                                    <span class="insignia bajo">Sin receta</span>
                                @else
                                    <small>Cuesta {{ $crc($costo) }} · Quedan {{ $crc($v->price - $costo) }}</small>
                                @endif
                            </span>
                        </button>
                    </article>
                @endforeach
            </div>
        @empty
            <div class="vacio"><h3>Primero crea productos</h3></div>
        @endforelse
    </section>
</div>

@foreach (['ing' => 'producto', 'rec' => 'receta'] as $tipo => $x)
<div class="hoja-wrap" id="hoja-{{ $tipo }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" method="POST" action="{{ route('ingredients.store') }}">
        @csrf
        <input type="hidden" name="_method" value="PUT">
        <input type="hidden" name="_form">
        <div class="hoja-cab"><h2></h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->any() && str_starts_with($viejoForm, $tipo))
                <div class="errores">@foreach (collect($errors->all())->unique() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif

            @if ($tipo === 'ing')
                <div class="campo-grupo"><label>Nombre</label><input class="campo" name="name" maxlength="120" placeholder="Ej: Pescado"></div>
                <div class="campo-grupo"><label>Se mide en</label>
                    <select class="campo" name="unit">
                        <option value="g">Gramos (g)</option><option value="ml">Mililitros (ml)</option><option value="und">Unidades</option>
                    </select>
                </div>
                <div class="campo-grupo"><label>Cuánto hay (<span class="u"></span>)</label><input class="campo" name="stock" inputmode="decimal"></div>
                <input type="hidden" name="stock_original">
                <div class="campo-grupo"><label>Avisar cuando queden (<span class="u"></span>)</label><input class="campo" name="min_stock" inputmode="decimal"></div>
                <div class="campo-grupo"><label>Costo en ₡ por <span class="por"></span></label><input class="campo" name="cost_ref" inputmode="decimal"></div>
                <div class="campo-grupo"><label class="sw-label">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" class="sw-check" name="is_active" value="1"><span class="sw-visual"></span><span>Activo</span>
                </label></div>
            @else
                <div class="campo-grupo"><label>Copiar de otra receta</label><select class="campo" id="copiar"></select></div>
                <div class="campo-grupo var-lista" id="lineas"></div>
                <button type="button" class="pb pb-borde var-agregar" id="agregar">+ Agregar ingrediente</button>
                <div class="resumen" id="resumen"></div>
            @endif
        </div>
        <div class="hoja-pie">
            @if ($tipo === 'ing')<button type="submit" form="f-borrar" class="pb pb-cor" id="borrar">Eliminar</button>@endif
            <button class="pb pb-nar">Guardar</button>
        </div>
    </form>
</div>
@endforeach
<form id="f-borrar" method="POST" hidden>@csrf @method('DELETE')</form>
@endsection

@push('scripts')
<script>
(() => {
    const ING = @json($datosIng), REC = @json($datosRec), VIEJO = @json($viejo);
    const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const colones = (n) => '₡' + Math.round(n).toLocaleString('es-CR');
    const hi = $('#hoja-ing'), hr = $('#hoja-rec'), borrar = $('#borrar');
    let actual = null, n = 0;

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 4000));
    $$('.tab').forEach((b) => b.onclick = () => {
        const i = +b.dataset.tab;
        $('.tabs').dataset.activa = i ? 'categorias' : 'x';
        $$('.tab').forEach((x) => x.setAttribute('aria-selected', x === b));
        $$('.panel').forEach((p, k) => p.hidden = k !== i);
    });

    const abrir = (h) => { h.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => h.classList.add('abierta'), 20); };
    const cerrar = (h) => { h.classList.remove('abierta'); document.documentElement.classList.remove('sin-scroll'); setTimeout(() => h.hidden = true, 320); };
    $$('[data-cerrar]').forEach((b) => b.onclick = () => cerrar(b.closest('.hoja-wrap')));

    function preparar(h, accion, titulo, editar, marca) {
        const f = $('form', h);
        f.action = accion;
        f.elements._method.disabled = !editar;
        f.elements._form.value = marca;
        $('h2', h).textContent = titulo;
        return f.elements;
    }

    function unidades() {
        const u = $('[name=unit]', hi).value;
        $$('.u', hi).forEach((s) => s.textContent = u);
        $('.por', hi).textContent = { g: 'kilo', ml: 'litro', und: 'unidad' }[u];
    }
    $('[name=unit]', hi).onchange = unidades;

    function ingrediente(id, previo) {
        const d = previo || ING[id] || { name: '', unit: 'g', stock: '0', min_stock: '0', cost_ref: '0', activo: true };
        const e = preparar(hi, id ? ING[id].accion : @json(route('ingredients.store')),
            id ? 'Editar ingrediente' : 'Nuevo ingrediente', !!id, 'ing-' + id);
        ['name', 'unit', 'stock', 'min_stock', 'cost_ref'].forEach((c) => e[c].value = d[c] ?? '');
        e.stock_original.value = id ? ING[id].stock : '';
        $('.sw-check', hi).checked = !!d.activo;
        borrar.hidden = !id;
        borrar.textContent = 'Eliminar';
        borrar.classList.remove('armado');
        if (id) $('#f-borrar').action = ING[id].eliminar;
        unidades();
        abrir(hi);
    }
    borrar.onclick = (ev) => {
        if (borrar.classList.contains('armado')) return;
        ev.preventDefault();
        borrar.classList.add('armado');
        borrar.textContent = '¿Seguro? Toca de nuevo';
    };

    function total() {
        let costo = 0;
        $$('#lineas .var-fila').forEach((f) => {
            const ing = ING[$('select', f).value];
            $('.unidad', f).textContent = ing ? ing.unit : '';
            if (ing) costo += ing.cost * (parseFloat($('input', f).value.replace(',', '.')) || 0);
        });
        $('#resumen').textContent = 'Cuesta ' + colones(costo) + ' · Quedan ' + colones(REC[actual].precio - costo);
    }

    function linea(item = {}) {
        const f = document.createElement('div');
        f.className = 'var-fila';
        const s = document.createElement('select');
        s.className = 'campo';
        s.name = `items[${n}][ingredient_id]`;
        s.add(new Option('Elige ingrediente', ''));
        Object.entries(ING).forEach(([id, i]) => {
            if (i.activo || id == item.ingredient_id) s.add(new Option(i.name, id));
        });
        s.value = item.ingredient_id || '';
        const q = document.createElement('input');
        q.className = 'campo';
        q.name = `items[${n++}][quantity]`;
        q.inputMode = 'decimal';
        q.placeholder = 'Cantidad';
        q.value = item.quantity || '';
        const u = document.createElement('span');
        u.className = 'unidad';
        const x = document.createElement('button');
        x.type = 'button';
        x.className = 'quitar';
        x.textContent = '✕';
        x.onclick = () => { f.remove(); total(); };
        s.onchange = q.oninput = total;
        f.append(s, q, u, x);
        $('#lineas').append(f);
    }

    function pintar(items) {
        $('#lineas').innerHTML = '';
        items.forEach(linea);
        total();
    }

    function receta(id, previo) {
        actual = id;
        preparar(hr, REC[id].accion, REC[id].titulo, true, 'rec-' + id);
        const c = $('#copiar');
        c.length = 0;
        c.add(new Option('No copiar', ''));
        Object.entries(REC).forEach(([k, r]) => { if (k != id && r.items.length) c.add(new Option(r.titulo, k)); });
        pintar(previo || REC[id].items);
        abrir(hr);
    }
    $('#copiar').onchange = (e) => { if (e.target.value) pintar(REC[e.target.value].items); };
    $('#agregar').onclick = () => { linea(); total(); };

    $$('[data-ing]').forEach((b) => b.onclick = () => ingrediente(b.dataset.ing));
    $$('[data-rec]').forEach((b) => b.onclick = () => receta(b.dataset.rec));

    const [tipo, id] = String(VIEJO._form || '').split('-');
    if (tipo === 'ing' && (!id || ING[id])) ingrediente(id, { ...VIEJO, activo: VIEJO.is_active === '1' });
    if (tipo === 'rec' && REC[id]) receta(id, Object.values(VIEJO.items || {}));
})();
</script>
@endpush