@push('estilos')
<style>
    #ventana-inv .hoja { width: min(720px, 100%); max-width: 100%; }
    #ventana-inv [hidden] { display: none !important; }
    #ventana-inv .linea { background: #D6EEFC; border-radius: 14px; padding: 10px; margin-bottom: 8px; display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 8px; }
    #ventana-inv .cuenta { display: grid; grid-template-columns: 1fr 120px; gap: 4px 10px; align-items: center; padding: 8px 0; border-bottom: 2px solid #D6EEFC; }
    #ventana-inv .dif { grid-column: 1 / -1; font-weight: 800; }
    #ventana-inv .falta { color: #a3281a; }
    #ventana-inv .sobra { color: #4d7a0a; }
    #ventana-inv .campo { width: 100%; min-height: 44px; }
    #ventana-inv .pb { min-height: 44px; margin-top: 8px; }
        #ventana-inv .periodo { background: #fff; border-radius: 14px; padding: 10px 14px; margin-top: 8px; box-shadow: 0 4px 14px rgba(11,79,138,.10); }
    #ventana-inv .periodo summary { cursor: pointer; min-height: 44px; }
    #ventana-inv .tabla { overflow-x: auto; }
    #ventana-inv table { border-collapse: collapse; font-size: .85rem; white-space: nowrap; }
    #ventana-inv th, #ventana-inv td { padding: 6px 10px; border-bottom: 2px solid #D6EEFC; text-align: right; }
    #ventana-inv th:first-child, #ventana-inv td:first-child { text-align: left; position: sticky; left: 0; background: #fff; }
</style>
@endpush

<div class="hoja-wrap" id="ventana-inv" hidden data-ok="{{ session('ok') }}"
    @if (old('lines')) data-abrir="ingreso" @elseif (old('counts')) data-abrir="conteo" @endif>
    <div class="hoja-fondo" data-cerrar></div>
    <div class="hoja">
        <div class="hoja-cab"><h2>Inventario</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            <div class="modos">
                <button type="button" class="pb pb-nar" data-tab="ingreso">Ingreso</button>
                <button type="button" class="pb pb-borde" data-tab="conteo">Conteo</button>
                                <button type="button" class="pb pb-borde" data-tab="historial">Historial</button>
            </div>

            @if ((old('lines') || old('counts')) && $errors->any())
                <p class="errores">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ route('inventory.entry') }}" data-panel="ingreso">
                @csrf
                <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div data-lineas></div>
                <button type="button" class="pb pb-borde" data-agregar="existente">+ Ingrediente</button>
                <button type="button" class="pb pb-borde" data-agregar="nuevo">+ Nuevo ingrediente</button>
                <button class="pb pb-nar">Guardar ingreso</button>
            </form>

            <form method="POST" action="{{ route('inventory.close') }}" data-panel="conteo" hidden>
                @csrf
                <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                <p class="nota">Escribí lo que hay. Lo que dejés vacío no cambia.</p>
                @foreach ($ingredients as $i)
                    <div class="cuenta" data-hay="{{ (float) $i->stock }}" data-unidad="{{ $i->unit }}" data-nombre="{{ $i->name }}"
                        @if ($isAdmin) data-costo="{{ (float) $i->cost }}" @endif>
                        <span><strong>{{ $i->name }}</strong><br><small>Sistema: {{ $num($i->stock) }} {{ $i->unit }}</small></span>
                        <input class="campo" type="number" name="counts[{{ $i->id }}]" min="0" step="0.001" inputmode="decimal">
                        <span class="dif"></span>
                    </div>
                @endforeach
                <p data-resumen hidden></p>
                               @unless ($canClose)
                    <p class="errores">Ya se cerró. Para otro cierre, primero registrá un ingreso o una compra.</p>
                @endunless
                <button type="button" class="pb pb-nar" data-revisar @disabled(! $canClose)>Revisar cierre</button>
                <button class="pb pb-cor" data-confirmar hidden>Confirmar cierre</button>
            </form>
                        <div data-panel="historial" hidden>
                @forelse ($periods as $p)
                    @php
                        $contados = $p->items->whereNotNull('counted');
                        $plata = $contados->sum(fn ($x) => $x->difference * $x->unit_cost);
                    @endphp
                    <details class="periodo">
                        <summary>
                            <strong>{{ $p->opened_at->format('d/m/Y') }} al {{ $p->closed_at->format('d/m/Y') }}</strong><br>
                            <small>Cerró {{ $p->closer?->name }} · {{ $contados->count() }} contados · {{ $contados->where('difference', '<', 0)->count() }} faltan · {{ $contados->where('difference', '>', 0)->count() }} sobran
                                @if ($isAdmin) · ₡{{ number_format($plata, 0, ',', '.') }} @endif
                            </small>
                        </summary>
                        <div class="tabla">
                            <table>
                                <tr><th>Ingrediente</th><th>Había</th><th>Compras</th><th>Ingresos</th><th>Vendido</th><th>Merma</th><th>Ajustes</th><th>Debería</th><th>Contado</th><th>Sobra/Falta</th></tr>
                                @foreach ($p->items as $x)
                                    <tr>
                                        <td>{{ $x->ingredient->name }} ({{ $x->ingredient->unit }})</td>
                                        @foreach (['opening', 'purchases', 'entries', 'sold', 'waste', 'adjustments', 'expected'] as $c)
                                            <td>{{ $num($x->$c) }}</td>
                                        @endforeach
                                        <td>{{ $x->counted === null ? 'Sin contar' : $num($x->counted) }}</td>
                                        <td class="{{ $x->difference < 0 ? 'falta' : ($x->difference > 0 ? 'sobra' : '') }}">{{ $x->difference === null ? '—' : $num($x->difference) }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    </details>
                @empty
                    <p class="nota">Todavía no hay cierres.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<template id="linea-existente">
    <div class="linea">
        <select class="campo" data-campo="ingredient_id" required>
            <option value="">Ingrediente…</option>
            @foreach ($ingredients as $i)
                <option value="{{ $i->id }}" data-hoy="{{ ($boughtToday[$i->id] ?? 0) > 0 ? $num($boughtToday[$i->id]) . ' ' . $i->unit : '' }}">{{ $i->name }} ({{ $i->unit }})</option>
            @endforeach
        </select>
        <input class="campo" type="number" data-campo="quantity" min="0.001" step="0.001" placeholder="Cantidad" required>
        <button type="button" class="pb pb-borde" data-quitar>Quitar</button>
        <small class="falta" data-aviso hidden></small>
    </div>
</template>

<template id="linea-nuevo">
    <div class="linea">
        <input class="campo" data-campo="name" maxlength="120" placeholder="Nombre" required>
        <select class="campo" data-campo="unit"><option value="g">Gramos</option><option value="ml">Mililitros</option><option value="und">Unidades</option></select>
        <input class="campo" type="number" data-campo="quantity" min="0.001" step="0.001" placeholder="Cantidad" required>
        <input class="campo" type="number" data-campo="min_stock" min="0" step="0.001" placeholder="Mínimo">
        <button type="button" class="pb pb-borde" data-quitar>Quitar</button>
    </div>
</template>

@push('scripts')
<script>
(() => {
    const v = document.getElementById('ventana-inv');
    const q = s => v.querySelector(s);
    const todos = s => v.querySelectorAll(s);
    const ingreso = q('[data-panel="ingreso"]');
    const conteo = q('[data-panel="conteo"]');
    const lineas = q('[data-lineas]');
    let n = 0;

    const leer = k => { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } };
    const poner = (k, d) => { try { localStorage.setItem(k, JSON.stringify(d)); } catch {} };
    const borrar = k => { try { localStorage.removeItem(k); } catch {} };
    if (v.dataset.ok === 'Ingreso guardado.') borrar('inv-ingreso');
    if (v.dataset.ok === 'Inventario cerrado.') borrar('inv-conteo');

    const guardarIngreso = () => poner('inv-ingreso', [...lineas.children].map(l => {
        const d = {};
        l.querySelectorAll('[data-campo]').forEach(c => d[c.dataset.campo] = c.value);
        return d;
    }));

    const avisar = l => {
        const s = l.querySelector('select[data-campo="ingredient_id"]');
        if (!s) return;
        const hoy = s.selectedOptions[0]?.dataset.hoy;
        const a = l.querySelector('[data-aviso]');
        a.hidden = !hoy;
        a.textContent = hoy ? 'Ya se compró hoy: ' + hoy + '. No lo sumés dos veces.' : '';
    };

    const agregar = (tipo, datos = {}) => {
        const l = document.getElementById('linea-' + tipo).content.firstElementChild.cloneNode(true);
        l.querySelectorAll('[data-campo]').forEach(c => {
            c.name = `lines[${n}][${c.dataset.campo}]`;
            if (datos[c.dataset.campo] !== undefined) c.value = datos[c.dataset.campo];
        });
        n++;
        l.querySelector('[data-quitar]').addEventListener('click', () => { l.remove(); guardarIngreso(); });
        lineas.appendChild(l);
        avisar(l);
    };

    const calcular = () => {
        let faltan = 0, sobran = 0, contados = 0, plata = 0, hayCosto = false;
        const borrador = {};
        conteo.querySelectorAll('.cuenta').forEach(f => {
            const c = f.querySelector('input');
            const d = f.querySelector('.dif');
            d.textContent = '';
            d.className = 'dif';
            if (c.value === '') return;
            borrador[c.name] = c.value;
            contados++;
            const dif = Math.round((Number(c.value) - Number(f.dataset.hay)) * 1000) / 1000;
            if (dif < 0) { faltan++; d.classList.add('falta'); }
            if (dif > 0) { sobran++; d.classList.add('sobra'); }
            d.textContent = dif === 0 ? 'Cuadra' : (dif < 0 ? 'Falta ' : 'Sobra ') + Math.abs(dif).toLocaleString('es-CR') + ' ' + f.dataset.unidad;
            if (f.dataset.costo !== undefined) { hayCosto = true; plata += dif * Number(f.dataset.costo); }
        });
        poner('inv-conteo', borrador);
        return `Contados: ${contados}. Faltan: ${faltan}. Sobran: ${sobran}.` + (hayCosto ? ` Diferencia: ₡${Math.round(plata).toLocaleString('es-CR')}.` : '');
    };

    const reiniciar = () => {
        q('[data-resumen]').hidden = true;
        q('[data-confirmar]').hidden = true;
        q('[data-revisar]').hidden = false;
    };

    const pestana = t => {
        todos('[data-tab]').forEach(b => {
            b.classList.toggle('pb-nar', b.dataset.tab === t);
            b.classList.toggle('pb-borde', b.dataset.tab !== t);
        });
        todos('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== t);
    };

    const abrir = () => {
        v.hidden = false;
        requestAnimationFrame(() => requestAnimationFrame(() => v.classList.add('abierta')));
    };

    document.querySelector('[data-abrir-ventana]').addEventListener('click', abrir);
    todos('[data-cerrar]').forEach(b => b.addEventListener('click', () => {
        v.classList.remove('abierta');
        setTimeout(() => v.hidden = true, 250);
    }));
    todos('[data-tab]').forEach(b => b.addEventListener('click', () => pestana(b.dataset.tab)));
    todos('[data-agregar]').forEach(b => b.addEventListener('click', () => { agregar(b.dataset.agregar); guardarIngreso(); }));
    ingreso.addEventListener('input', guardarIngreso);
    lineas.addEventListener('change', e => { avisar(e.target.closest('.linea')); guardarIngreso(); });
    conteo.addEventListener('input', () => { calcular(); reiniciar(); });
    q('[data-revisar]').addEventListener('click', () => {
        const r = q('[data-resumen]');
        r.textContent = calcular();
        r.hidden = false;
        q('[data-revisar]').hidden = true;
        q('[data-confirmar]').hidden = false;
    });

    [ingreso, conteo].forEach(f => f.addEventListener('submit', e => {
        const vacio = f === ingreso && !lineas.children.length;
        if (vacio || !navigator.onLine) {
            e.preventDefault();
            alert(vacio ? 'Agregá al menos un ingrediente.' : 'Sin internet. Tu borrador está guardado.');
            return;
        }
        f.querySelectorAll('button').forEach(b => b.disabled = true);
    }));

    (leer('inv-ingreso') || []).forEach(d => agregar('name' in d ? 'nuevo' : 'existente', d));
    const antes = leer('inv-conteo') || {};
    conteo.querySelectorAll('input[type="number"]').forEach(c => { if (antes[c.name] !== undefined) c.value = antes[c.name]; });
    calcular();

    if (v.dataset.abrir) { pestana(v.dataset.abrir); abrir(); }
})();
</script>
@endpush