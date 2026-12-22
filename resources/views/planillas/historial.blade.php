@push('estilos')
<style>
    .etq.anulado { background: #FDE3DE; color: #E8503A; }
</style>
@endpush

@php $anulandoPago = $de('anular-pago', 'payroll_id'); @endphp

<div class="hoja-wrap" id="hoja-historial" data-reabrir="{{ $errors->any() ? $anulandoPago : '' }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" id="form-anular-pago" method="POST" action="{{ $anulandoPago ? route('payroll.void', $anulandoPago) : '' }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="formulario" value="anular-pago">
        <input type="hidden" name="payroll_id" value="{{ $anulandoPago }}">
        <div class="hoja-cab"><h2>Pago</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->any() && $formulario === 'anular-pago')
                <div class="errores">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <div class="detalle">
                @foreach (['empleado' => 'Empleado', 'periodo' => 'Periodo', 'fecha' => 'Pagado el', 'dias' => 'Días', 'salario' => 'Salario', 'extras' => 'Extras', 'rebajos' => 'Rebajos', 'vales' => 'Vales', 'total' => 'Total pagado', 'metodo' => 'Pagado en', 'usuario' => 'Registró', 'anulado' => 'Anulado por'] as $clave => $nombre)
                    <div data-renglon="{{ $clave }}"><span>{{ $nombre }}</span><strong></strong></div>
                @endforeach
            </div>
            <div class="detalle" id="conceptos"></div>
            <div class="campo-grupo" id="grupo-anular"><label>Motivo de anulación</label><input class="campo" name="void_reason" maxlength="200" value="{{ $de('anular-pago', 'void_reason') }}" required></div>
        </div>
        <div class="hoja-pie" id="pie-anular">
            <button class="pb pb-cor">Anular pago</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(() => {
    const $ = (s) => document.querySelector(s), $$ = (s) => [...document.querySelectorAll(s)];
    const hoja = $('#hoja-historial'), form = $('#form-anular-pago');

    function ver(d) {
        form.action = d.url;
        form.elements['payroll_id'].value = d.id;
        $$('[data-renglon]').forEach((r) => {
            const valor = d[r.dataset.renglon];
            r.hidden = !valor;
            r.querySelector('strong').textContent = valor;
        });

        const conceptos = $('#conceptos');
        conceptos.innerHTML = '';
        JSON.parse(d.items).forEach((i) => {
            const renglon = document.createElement('div');
            const nombre = document.createElement('span');
            const monto = document.createElement('strong');
            nombre.textContent = (i.type === 'extra' ? 'Extra: ' : 'Rebajo: ') + i.concept;
            monto.textContent = '₡' + i.amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            renglon.append(nombre, monto);
            conceptos.append(renglon);
        });

        const anulado = Boolean(d.anulado);
        $('#grupo-anular').hidden = anulado;
        $('#pie-anular').hidden = anulado;
        form.elements['void_reason'].disabled = anulado;

        hoja.hidden = false;
        document.documentElement.classList.add('sin-scroll');
        setTimeout(() => hoja.classList.add('abierta'), 20);
    }

    $$('.fila-pago').forEach((f) => f.onclick = () => {
        form.querySelector('.errores')?.remove();
        form.elements['void_reason'].value = '';
        ver(f.dataset);
    });
    form.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        if (e.submitter) e.submitter.disabled = true;
    };

    const fallido = $$('.fila-pago').find((f) => f.dataset.id === hoja.dataset.reabrir);
    if (fallido) ver(fallido.dataset);
})();
</script>
@endpush