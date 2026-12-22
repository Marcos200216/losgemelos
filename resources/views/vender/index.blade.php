@extends('layouts.modulo')
@section('modulo', 'Vender')
@include('layouts.estilos-app')

@php
    $u = auth()->user();
    $puedeCaja = $u->role === 'admin' || $u->permissions === null || in_array('cash', (array) $u->permissions);
    $vieja = $session && $session->isStale();
    $dolar = $rate > 0 ? '₡' . number_format($rate, 2, ',', '.') : 'sin configurar';
    $icono = fn ($i) => asset('images/icons/' . ($i ?: 'generico.png'));
@endphp

@push('estilos')
<style>
    .prod, .hoja-wrap, .ventana { --az:#0B4F8A; --cel:#D6EEFC; --celf:#3BB0F0; --nar:#F58220; --amar:#FFC400; --ver:#7AB317; --cor:#E8503A; --tx:#1B2A38; --borde:#cfe3f3; }
    .cambio { display:inline-flex; gap:6px; padding:3px 10px; margin-bottom:8px; border-radius:999px; background:var(--ver); color:#fff; font-size:.8rem; font-weight:800; }
    .aviso { background:#fdecea; color:#a3281a; border-radius:14px; padding:12px 14px; font-weight:800; margin-bottom:12px; }
    .pos { display:grid; gap:16px; }
    .productos { display:grid; grid-template-columns:repeat(auto-fill,minmax(130px,1fr)); gap:10px; align-content:start; }
    .prd { display:flex; flex-direction:column; align-items:center; gap:6px; min-height:128px; padding:12px 8px; border:0; border-bottom:6px solid var(--c); border-radius:20px; background:#fff; font:inherit; font-weight:800; color:var(--tx); cursor:pointer; box-shadow:0 4px 14px rgba(11,79,138,.12); transition:transform .15s; }
    .prd:active { transform:scale(.94); }
    .prd img { width:54px; height:54px; object-fit:contain; }
    .prd small { color:var(--az); }
    .cuenta { background:#fff; border-radius:22px; padding:16px; box-shadow:0 4px 16px rgba(11,79,138,.12); }
    .cuenta h2 { margin:0 0 8px; color:var(--az); font-size:1.2rem; }
    .linea { display:grid; grid-template-columns:1fr auto; gap:4px 8px; padding:10px 0; border-bottom:1px dashed var(--borde); font-weight:800; }
    .linea small { display:block; color:#5b6b79; }
    .cant { grid-column:1/-1; display:flex; align-items:center; gap:8px; }
    .cant button { min-width:44px; height:44px; border:0; border-radius:12px; background:var(--cel); color:var(--az); font:inherit; font-size:1.2rem; font-weight:800; cursor:pointer; }
    .cant .quita { margin-left:auto; padding:0 12px; font-size:.9rem; color:#a3281a; background:#fdecea; }
    .total { display:flex; justify-content:space-between; align-items:baseline; padding:12px 0; font-weight:800; }
    .total strong { font-size:2.1rem; color:var(--az); }
    .cuenta .pb { width:100%; min-height:58px; font-size:1.2rem; }
    .barra-cobro { position:fixed; left:12px; right:12px; bottom:calc(12px + env(safe-area-inset-bottom)); z-index:60; min-height:60px; justify-content:space-between; font-size:1.2rem; }
    .metodos { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; padding:5px; border-radius:16px; background:var(--cel); }
    .metodos button { min-height:44px; border:0; border-radius:12px; background:transparent; color:var(--az); font:inherit; font-weight:800; cursor:pointer; transition:background .2s; }
    .metodos button.activo { background:var(--az); color:#fff; }
    .resultado { margin-top:16px; padding:14px; border-radius:16px; background:var(--cel); text-align:center; font-weight:800; }
    .resultado strong { display:block; font-size:2rem; color:var(--az); }
    .ventana { width:min(92vw,380px); border:0; border-radius:24px; padding:20px; color:var(--tx); text-align:center; }
    .ventana::backdrop { background:rgba(27,42,56,.55); }
    .ventana[open] { animation:aparece .25s; }
    .ventana .pb { width:100%; margin-top:10px; }
    .vuelto { font-size:2.4rem; font-weight:800; color:var(--az); }
    @media (min-width:900px) {
        .pos { grid-template-columns:1fr 360px; align-items:start; }
        .cuenta { position:sticky; top:72px; max-height:calc(100dvh - 90px); overflow-y:auto; }
        .barra-cobro { display:none !important; }
    }
</style>
@endpush

@section('contenido')
<div class="prod" id="vender" data-token="{{ csrf_token() }}" data-url="{{ route('sell.store') }}" data-rate="{{ $rate }}" data-user="{{ $u->id }}">
    @if (session('ok')) <div class="toasts"><div class="toast ok">{{ session('ok') }}</div></div> @endif
    @if ($errors->any()) <div class="aviso">{{ $errors->first() }}</div> @endif

    @if (! $session)
        <div class="vacio">
            <h3>La caja está cerrada</h3>
            @if ($puedeCaja)
                <p>Escribe con cuánto efectivo abres para empezar a vender.</p>
                <form method="POST" action="{{ route('cash.open') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <input class="campo" type="number" name="opening_amount" min="0" step="1" inputmode="numeric" placeholder="Efectivo inicial ₡" required style="max-width:280px">
                    <p></p>
                    <button class="pb pb-nar">Abrir caja</button>
                </form>
            @else
                <p>Pídele a la administradora que abra la caja.</p>
            @endif
        </div>
    @else
        @if ($vieja)
            <div class="aviso">La caja del {{ $session->opened_at->format('d/m/Y') }} sigue abierta. Ciérrala antes de vender.</div>
        @endif

        <div class="acciones">
            <div class="buscar"><input type="search" id="buscar" placeholder="Buscar producto" autocomplete="off" aria-label="Buscar producto" style="padding-left:16px"></div>
        </div>

        <div class="chips">
            <button type="button" class="chip activo" data-cat="">Todo</button>
            @foreach ($categories as $c)
                <button type="button" class="chip" data-cat="{{ $c->id }}"><img src="{{ $icono($c->icon) }}" alt="">{{ $c->name }}</button>
            @endforeach
        </div>

        <div class="pos">
            <div class="productos">
                <p class="nota" id="sin-resultados" hidden>No hay coincidencias.</p>
                @foreach ($categories as $c)
                    @foreach ($c->products->filter(fn ($p) => $p->variants->isNotEmpty()) as $p)
                        <button type="button" class="prd" style="--c: {{ $c->color ?: '#0B4F8A' }}" data-cat="{{ $c->id }}" data-n="{{ $p->name }}"
                            data-v="{{ json_encode($p->variants->map(fn ($v) => ['id' => $v->id, 'n' => $v->name, 'p' => (float) $v->price])->values()) }}">
                            <img src="{{ $icono($p->icon) }}" alt="" onerror="this.onerror=null;this.src='{{ asset('images/icons/generico.png') }}'">
                            {{ $p->name }}
                            <small>desde ₡{{ number_format($p->variants->min('price'), 0, ',', '.') }}</small>
                        </button>
                    @endforeach
                @endforeach
            </div>

            <aside class="cuenta">
                @if ($rate > 0) <span class="cambio">Cambio dólar <span>{{ $dolar }}</span></span> @endif
                <h2>Cuenta</h2>
                <div id="lineas"></div>
                <div class="total"><span>Total</span><strong class="t-total">₡0</strong></div>
                <button type="button" class="pb pb-nar abrir-cobro" @disabled($vieja)>Cobrar</button>
            </aside>
        </div>

        <button type="button" class="pb pb-nar barra-cobro abrir-cobro" @disabled($vieja) hidden><span>Cobrar</span><span class="t-total">₡0</span></button>
    @endif
</div>

<div class="hoja-wrap" id="hoja" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <div class="hoja">
        <div class="hoja-cab">
            <h2>Cobrar <span class="t-total"></span></h2>
            <button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button>
        </div>
        <div class="hoja-cuerpo">
            <div class="errores" id="error" hidden></div>

            <div class="metodos">
                <button type="button" data-m="cash" class="activo">Efectivo</button>
                <button type="button" data-m="sinpe">SINPE</button>
                <button type="button" data-m="card">Tarjeta</button>
                <button type="button" data-m="credit">Crédito</button>
            </div>

            <div class="campo-grupo" id="z-credit" hidden>
                <label for="p-cliente">Cliente</label>
                <select class="campo" id="p-cliente">
                    <option value="">Elige un cliente</option>
                    @foreach ($clients ?? [] as $cl)
                        <option value="{{ data_get($cl, 'id') }}" data-name="{{ data_get($cl, 'name') }}" data-debt="{{ (float) data_get($cl, 'debt') }}">{{ data_get($cl, 'name') }} · debe ₡{{ number_format((float) data_get($cl, 'debt'), 0, ',', '.') }}</option>
                    @endforeach
                </select>
            </div>

            <div id="z-cash">
                @if ($rate > 0)
                    <div class="campo-grupo"><label class="sw-label"><input type="checkbox" class="sw-check" id="en-usd"><span class="sw-visual"></span>Paga con dólares</label></div>
                @endif
                <div class="campo-grupo" id="z-crc">
                    <label for="p-cash">Con cuánto paga</label>
                    <input class="campo pago" id="p-cash" type="number" min="0" step="1" inputmode="numeric">
                </div>
                <div id="z-usd" hidden>
                    <div class="campo-grupo">
                        <label for="p-usd">Dólares recibidos <span id="total-usd"></span></label>
                        <input class="campo pago" id="p-usd" type="number" min="0" step="0.01" inputmode="decimal">
                    </div>
                    <div class="campo-grupo" id="z-resto" hidden>
                        <label for="p-resto">Completa en colones</label>
                        <input class="campo pago" id="p-resto" type="number" min="0" step="1" inputmode="numeric">
                    </div>
                </div>
            </div>

            <div class="campo-grupo" id="z-monto" hidden>
                <label for="p-monto">Monto</label>
                <input class="campo pago" id="p-monto" type="number" min="0" step="1" inputmode="numeric">
            </div>

            @if ($canDiscount)
                <details class="campo-grupo">
                    <summary class="etiqueta">Aplicar descuento</summary>
                    <input class="campo" id="descuento" type="number" min="0" step="1" placeholder="Descuento en ₡">
                    <input class="campo" id="motivo" maxlength="200" placeholder="Motivo (obligatorio)" style="margin-top:8px">
                </details>
            @endif

            <div class="resultado"><span id="res-titulo">Falta</span><strong id="res-monto"></strong></div>
        </div>
        <div class="hoja-pie"><button type="button" class="pb pb-nar" id="confirmar">Confirmar cobro</button></div>
    </div>
</div>

<dialog class="ventana" id="variantes">
    <h3 id="var-titulo"></h3>
    <div id="var-lista"></div>
    <button type="button" class="pb pb-borde" data-salir>Cancelar</button>
</dialog>

<dialog class="ventana" id="hecha">
    <h3 id="hecha-titulo"></h3>
    <div id="hecha-etiqueta">Vuelto en colones</div>
    <div class="vuelto" id="hecha-vuelto"></div>
    <button type="button" class="pb pb-nar" data-salir>Nueva venta</button>
    <p><a id="ticket-venta" class="pb pb-nar" href="#" data-imprimir data-base="{{ url('ventas') }}" style="display:flex;align-items:center;justify-content:center;min-height:44px;text-decoration:none">Imprimir ticket</a></p>
    @include('ventas.imprimir')
    <details>
        <summary style="min-height:44px;padding-top:12px">Deshacer esta venta</summary>
        <input class="campo" id="razon" maxlength="200" placeholder="Motivo (obligatorio)">
        <button type="button" class="pb pb-cor" id="anular">Anular venta</button>
        <p class="nota" id="anular-error"></p>
    </details>
</dialog>
@endsection

@push('scripts')
<script>
(() => {
    const root = document.getElementById('vender');
    if (!root.querySelector('.pos')) return;

    const $ = id => document.getElementById(id);
    const all = s => document.querySelectorAll(s);
    const money = n => '₡' + Math.round(n).toLocaleString('de-DE');
    const rate = Number(root.dataset.rate);
    const clave = 'venta-' + root.dataset.user;
    const nuevoToken = () => Date.now() + '-' + Math.random().toString(36).slice(2);

    const catalogo = {};
    all('.prd').forEach(b => JSON.parse(b.dataset.v).forEach(v => catalogo[v.id] = { producto: b.dataset.n, ...v }));

    // La cuenta se guarda en el equipo para no perderla si falla el internet
    let estado = { items: {}, pendiente: null };
    try { estado = JSON.parse(sessionStorage.getItem(clave)) || estado; } catch (e) {}
    Object.keys(estado.items).forEach(id => { if (!catalogo[id]) delete estado.items[id]; });
    const guardar = () => { try { sessionStorage.setItem(clave, JSON.stringify(estado)); } catch (e) {} };

    let ultima = null;

    const subtotal = () => Object.entries(estado.items).reduce((s, [id, q]) => s + catalogo[id].p * q, 0);
    const total = () => Math.max(0, subtotal() - Number($('descuento')?.value || 0));
    const valor = id => Number($(id)?.value || 0);
    let metodo = 'cash';
    const enUsd = () => metodo === 'cash' && !!$('en-usd')?.checked;

    // En blanco significa que paga exacto (en dólares sí hay que escribir cuánto)
    function armarPagos() {
        const t = total();
        const pago = (method, amount, currency = 'CRC') => ({ method, currency, amount });
        if (metodo === 'credit') return [];
        let lista;
        if (metodo !== 'cash') {
            const m = valor('p-monto') || t;
            lista = [pago(metodo, m), pago('cash', t - m)];
        } else if (enUsd()) {
            lista = [pago('cash', valor('p-usd'), 'USD'), pago('cash', valor('p-resto'))];
        } else {
            lista = [pago('cash', valor('p-cash') || t)];
        }
        return lista.filter(p => p.amount > 0);
    }
    const recibido = () => armarPagos().reduce((s, p) => s + (p.currency === 'USD' ? Math.round(p.amount * rate) : p.amount), 0);

    function el(tag, texto, clase) {
        const e = document.createElement(tag);
        e.textContent = texto;
        if (clase) e.className = clase;
        return e;
    }

    function pintar() {
        const caja = $('lineas');
        caja.replaceChildren();
        Object.entries(estado.items).forEach(([id, q]) => {
            const v = catalogo[id];
            const fila = el('div', '', 'linea');
            const nombre = el('span', v.producto);
            nombre.append(el('small', v.n));
            const cant = el('div', '', 'cant');
            const boton = (txt, accion, clase) => {
                const b = el('button', txt, clase);
                b.type = 'button';
                b.onclick = () => cambiar(id, accion);
                return b;
            };
            cant.append(boton('−', -1), el('span', q), boton('+', 1), boton('Quitar', -q, 'quita'));
            fila.append(nombre, el('span', money(v.p * q)), cant);
            caja.append(fila);
        });
        const vacia = !Object.keys(estado.items).length;
        if (vacia) caja.append(el('p', 'Toca un producto para agregarlo.', 'nota'));
        all('.t-total').forEach(e => e.textContent = money(total()));
        root.querySelector('.barra-cobro').hidden = vacia;
        calcular();
    }

    function cambiar(id, n) {
        if (estado.pendiente) return abrirHoja('Hay un cobro sin confirmar. Toca "Reintentar cobro" antes de cambiar la cuenta.');
        const q = Math.min(99, (estado.items[id] || 0) + n);
        if (q > 0) estado.items[id] = q; else delete estado.items[id];
        guardar();
        pintar();
    }

    function calcular() {
        const t = total();
        const dif = recibido() - t;
        const resto = metodo !== 'cash' && metodo !== 'credit' && valor('p-monto') > 0 ? t - valor('p-monto') : 0;
        $('z-cash').hidden = metodo !== 'cash';
        $('z-monto').hidden = metodo === 'cash' || metodo === 'credit';
        $('z-credit').hidden = metodo !== 'credit';
        $('p-cash').placeholder = 'Exacto: ' + money(t);
        $('p-monto').placeholder = money(t);
        if (rate > 0) {
            $('z-crc').hidden = enUsd();
            $('z-usd').hidden = !enUsd();
            $('total-usd').textContent = '(total $' + (Math.ceil(t / rate * 100) / 100).toFixed(2) + ')';
            $('z-resto').hidden = !(valor('p-usd') > 0 && (Math.round(valor('p-usd') * rate) < t));
        }
        if (metodo === 'credit') {
            $('res-titulo').textContent = 'Queda a crédito';
            $('res-monto').textContent = money(t);
        } else if (resto > 0) {
            $('res-titulo').textContent = 'El resto en efectivo';
            $('res-monto').textContent = money(resto);
        } else {
            $('res-titulo').textContent = dif < 0 ? 'Falta' : dif > 0 ? 'Vuelto en colones' : 'A cobrar';
            $('res-monto').textContent = money(dif === 0 ? t : Math.abs(dif));
        }
        $('confirmar').textContent = estado.pendiente ? 'Reintentar cobro' : 'Confirmar cobro';
    }

    function error(texto) {
        $('error').textContent = texto || '';
        $('error').hidden = !texto;
    }

    function abrirHoja(aviso) {
        const h = $('hoja');
        h.hidden = false;
        document.documentElement.classList.add('sin-scroll');
        requestAnimationFrame(() => h.classList.add('abierta'));
        error(aviso);
        calcular();
    }

    function cerrarHoja() {
        $('hoja').classList.remove('abierta');
        document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => $('hoja').hidden = true, 300);
    }

    async function enviar(url, datos) {
        const r = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.token },
            body: JSON.stringify(datos)
        });
        const json = await r.json().catch(() => ({}));
        if (r.status === 419) json.message = 'La sesión venció. Recarga la página; la cuenta se conserva.';
        if (r.ok && json.id && json.number) {
            const t = document.getElementById('ticket-venta');
            t.href = t.dataset.base + '/' + json.id + '/ticket';
        }
        return { ok: r.ok, status: r.status, json };
    }

    async function cobrar() {
        error('');
        if (!estado.pendiente) {
            if (metodo !== 'cash' && valor('p-monto') > total()) return error('El monto no puede ser mayor al total.');
            if (metodo === 'credit' && !$('p-cliente').value) return error('Elige el cliente.');
            if (metodo !== 'credit' && total() > 0 && recibido() < total()) return error('Los pagos no cubren el total.');
            const pagos = armarPagos();
            estado.pendiente = {
                token: nuevoToken(),
                items: Object.entries(estado.items).map(([id, q]) => ({ variant_id: Number(id), quantity: q })),
                payments: pagos,
                client_id: metodo === 'credit' ? Number($('p-cliente').value) : null,
                discount: valor('descuento'),
                discount_reason: $('motivo')?.value || null
            };
            guardar();
        }

        $('confirmar').disabled = true;
        try {
            const r = await enviar(root.dataset.url, estado.pendiente);
            if (r.ok && r.json.id) {
                const cliente = estado.pendiente.client_id;
                const credito = cliente ? total() : 0;
                ultima = r.json;
                estado = { items: {}, pendiente: null };
                guardar();
                all('#hoja input').forEach(i => { i.value = ''; i.checked = false; });
                elegir('cash');
                cerrarHoja();
                pintar();
                $('hecha-titulo').textContent = 'Venta #' + ultima.number + ' registrada';
                $('hecha-etiqueta').textContent = cliente ? 'Queda a crédito' : 'Vuelto en colones';
                $('hecha-vuelto').textContent = money(cliente ? credito : ultima.change);
                const op = cliente && $('p-cliente').querySelector('option[value="' + cliente + '"]');
                if (op) {
                    op.dataset.debt = Number(op.dataset.debt) + credito;
                    op.textContent = op.dataset.name + ' · debe ' + money(op.dataset.debt);
                }
                $('p-cliente').value = '';
                $('razon').value = '';
                $('anular-error').textContent = '';
                $('anular').disabled = false;
                $('hecha').showModal();
            } else {
                // Si el servidor la rechazó, se puede corregir y volver a enviar
                if (r.status === 422) { estado.pendiente = null; guardar(); }
                error(r.json.message || 'No se pudo confirmar. Toca "Reintentar cobro".');
            }
        } catch (e) {
            error('Sin conexión. La cuenta está guardada: toca "Reintentar cobro".');
        }
        $('confirmar').disabled = false;
        calcular();
    }

    let categoria = '';
    const plano = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    function filtrar() {
        const texto = plano($('buscar').value.trim());
        let hay = 0;
        all('.prd').forEach(p => {
            const nombres = plano(p.dataset.n + ' ' + JSON.parse(p.dataset.v).map(v => v.n).join(' '));
            // Al escribir se busca en todas las categorías
            const ver = texto ? nombres.includes(texto) : !categoria || p.dataset.cat === categoria;
            p.style.display = ver ? '' : 'none';
            if (ver) hay++;
        });
        $('sin-resultados').hidden = hay > 0;
    }
    function marcar(cat) {
        categoria = cat;
        all('.chip').forEach(x => x.classList.toggle('activo', x.dataset.cat === cat));
    }
    all('.chip').forEach(c => c.onclick = () => { $('buscar').value = ''; marcar(c.dataset.cat); filtrar(); });
    $('buscar').oninput = () => { marcar(''); filtrar(); };

    function elegir(m) {
        metodo = m;
        all('[data-m]').forEach(b => b.classList.toggle('activo', b.dataset.m === m));
        error('');
        calcular();
    }
    all('[data-m]').forEach(b => b.onclick = () => elegir(b.dataset.m));
    if ($('en-usd')) $('en-usd').onchange = calcular;

    all('.prd').forEach(b => b.onclick = () => {
        const vs = JSON.parse(b.dataset.v);
        if (vs.length === 1) return cambiar(vs[0].id, 1);
        $('var-titulo').textContent = b.dataset.n;
        $('var-lista').replaceChildren(...vs.map(v => {
            const o = el('button', v.n + '  ' + money(v.p), 'pb pb-nar');
            o.type = 'button';
            o.onclick = () => { $('variantes').close(); cambiar(v.id, 1); };
            return o;
        }));
        $('variantes').showModal();
    });

    all('.abrir-cobro').forEach(b => b.onclick = () => {
        if (Object.keys(estado.items).length) abrirHoja();
    });
    all('#hoja [data-cerrar]').forEach(b => b.onclick = cerrarHoja);
    all('[data-salir]').forEach(b => b.onclick = () => b.closest('dialog').close());
    all('.pago').forEach(i => i.oninput = calcular);
    if ($('descuento')) $('descuento').oninput = pintar;
    $('confirmar').onclick = cobrar;

    $('anular').onclick = async () => {
        const reason = $('razon').value.trim();
        if (!reason) return $('anular-error').textContent = 'Escribe el motivo.';
        $('anular').disabled = true;
        try {
            const r = await enviar(root.dataset.url + '/' + ultima.id + '/anular', { reason });
            $('anular-error').textContent = r.json.message || 'No se pudo anular.';
            $('anular').disabled = r.ok;
        } catch (e) {
            $('anular-error').textContent = 'Sin conexión. Intenta de nuevo.';
            $('anular').disabled = false;
        }
    };

    pintar();
})();
</script>
@endpush