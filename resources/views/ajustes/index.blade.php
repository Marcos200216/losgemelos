@extends('layouts.modulo')
@section('modulo', 'Ajustes')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .ajustes { display: grid; gap: 12px; align-items: start; }
    @media (min-width: 800px) { .ajustes { grid-template-columns: 1fr 1fr; } }
    .tarjeta { background: #fff; border-radius: 16px; padding: 16px; box-shadow: 0 4px 14px rgba(11,79,138,.10); border-left: 6px solid #0B4F8A; animation: subir .3s ease both; }
    .tarjeta.cambio { border-left-color: #F58220; animation-delay: .08s; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .tarjeta h3 { margin: 0 0 10px; color: #0B4F8A; }
    .valor { display: block; font-size: 2.2rem; font-weight: 800; color: #0B4F8A; }
    .etq { display: inline-block; border-radius: 999px; padding: 3px 12px; font-size: .8rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .etq.hacienda { background: #7AB317; color: #1B2A38; }
    .etq.manual { background: #FFC400; color: #1B2A38; }
    .detalle { display: block; margin-top: 8px; }
    .renglon { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 2px solid #D6EEFC; }
    .renglon strong { text-align: right; overflow-wrap: anywhere; }
    .botones { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .botones form { flex: 1; display: flex; }
    .botones form .pb, .botones > .pb { flex: 1; min-height: 44px; }
</style>
@endpush

@section('contenido')
@php
    $etiquetas = [
        'business_name' => 'Nombre',
        'business_id' => 'Cédula',
        'business_phone' => 'Teléfono',
        'business_address' => 'Dirección',
        'business_ticket_note' => 'Mensaje del ticket',
    ];
    $maximos = [
        'business_name' => 80,
        'business_id' => 30,
        'business_phone' => 30,
        'business_address' => 200,
        'business_ticket_note' => 150,
    ];
    $fuentes = ['hacienda' => 'Hacienda', 'manual' => 'A mano'];
@endphp

<div class="prod">
    <div class="toasts">
        @if (session('ok'))<div class="toast ok">✓ {{ session('ok') }}</div>@endif
        @if (session('error'))<div class="toast err">{{ session('error') }}</div>@endif
    </div>

    <div class="ajustes">
        <section class="tarjeta">
            <h3>Datos del negocio</h3>
            @foreach ($etiquetas as $clave => $nombre)
                <div class="renglon"><span>{{ $nombre }}</span><strong>{{ $business[$clave] ?: '—' }}</strong></div>
            @endforeach
            <div class="botones">
                <button type="button" class="pb pb-nar" data-abrir="hoja-negocio">Editar</button>
            </div>
        </section>

        <section class="tarjeta cambio">
            <h3>Tipo de cambio (compra)</h3>
            <span class="valor">₡{{ number_format($rate['rate'], 2, ',', '.') }}</span>
            <span class="etq {{ $rate['source'] }}">{{ $fuentes[$rate['source']] ?? 'Sin registrar' }}</span>
            @if ($rate['date'])
                <small class="detalle">
                    Fecha: {{ \Illuminate\Support\Carbon::parse($rate['date'])->format('d/m/Y') }} · Guardó: {{ $rate['user'] }}
                </small>
            @endif
            <div class="botones">
                <form method="POST" action="{{ route('settings.sync') }}">
                    @csrf
                    <button class="pb pb-nar">Actualizar desde Hacienda</button>
                </form>
                <button type="button" class="pb pb-borde" data-abrir="hoja-cambio">Escribir a mano</button>
            </div>
        </section>
    </div>
</div>

<div class="hoja-wrap" id="hoja-negocio" data-reabrir="{{ $errors->business->any() ? '1' : '0' }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" method="POST" action="{{ route('settings.business') }}">
        @csrf
        @method('PUT')
        <div class="hoja-cab"><h2>Datos del negocio</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->business->any())
                <div class="errores">@foreach ($errors->business->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
            @foreach ($etiquetas as $clave => $nombre)
                <div class="campo-grupo">
                    <label>{{ $nombre }}</label>
                    <input class="campo" name="{{ $clave }}" maxlength="{{ $maximos[$clave] }}" value="{{ old($clave, $business[$clave]) }}" @required($clave === 'business_name')>
                </div>
            @endforeach
        </div>
        <div class="hoja-pie"><button class="pb pb-nar">Guardar</button></div>
    </form>
</div>

<div class="hoja-wrap" id="hoja-cambio" data-reabrir="{{ $errors->rate->any() ? '1' : '0' }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" method="POST" action="{{ route('settings.rate') }}">
        @csrf
        @method('PUT')
        <div class="hoja-cab"><h2>Tipo de cambio</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->rate->any())
                <div class="errores">{{ $errors->rate->first() }}</div>
            @endif
            <div class="campo-grupo">
                <label>Colones por dólar</label>
                <input class="campo" type="number" name="rate" min="100" max="2000" step="0.01" inputmode="decimal" value="{{ old('rate', $rate['rate']) }}" required>
            </div>
        </div>
        <div class="hoja-pie"><button class="pb pb-nar">Guardar</button></div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const $$ = (s) => [...document.querySelectorAll(s)];
    const abrir = (h) => { h.hidden = false; document.documentElement.classList.add('sin-scroll'); setTimeout(() => h.classList.add('abierta'), 20); };
    const cerrar = (h) => {
        h.classList.remove('abierta');
        document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => h.hidden = true, 320);
    };

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));
    $$('[data-abrir]').forEach((b) => b.onclick = () => abrir(document.getElementById(b.dataset.abrir)));
    $$('[data-cerrar]').forEach((b) => b.onclick = () => cerrar(b.closest('.hoja-wrap')));
    $$('[data-reabrir="1"]').forEach(abrir);

    $$('.prod form, .hoja-wrap form').forEach((f) => f.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        f.querySelector('button:not([type="button"])').disabled = true;
    });
})();
</script>
@endpush