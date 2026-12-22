@push('estilos')
<style>
    .par { display: grid; grid-template-columns: 1fr auto; gap: 6px; align-items: stretch; }
    .par .btn-pagar { min-width: 100px; }
    .dos { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .dos > * { min-width: 0; }
    .extra { display: grid; grid-template-columns: 1fr 1fr auto; gap: 6px; margin-bottom: 8px; padding-bottom: 8px; border-bottom: 1px solid #D6EEFC; }
    .extra .campo { min-width: 0; width: 100%; }
    .extra .concepto { grid-column: 1 / -1; }
    .quitar { min-width: 44px; min-height: 44px; border: 0; border-radius: 12px; background: #D6EEFC; color: #E8503A; font-weight: 800; cursor: pointer; }
    .cuenta { background: #D6EEFC; border-radius: 16px; padding: 10px 14px; margin-top: 10px; }
    .cuenta div { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; }
    .cuenta .total { font-size: 1.3rem; color: #0B4F8A; font-weight: 800; border-top: 2px solid #fff; margin-top: 4px; padding-top: 8px; }
        #mas-extra { display: block; width: 100%; margin: 12px 0; }
</style>
@endpush

<div class="hoja-wrap" id="hoja-pago" data-reabrir="{{ $errors->any() && $formulario === 'pagar' ? $de('pagar', 'employee_id') : '' }}" hidden>
    <div class="hoja-fondo" data-cerrar></div>
    <form class="hoja" id="form-pago" method="POST" action="{{ route('payroll.pay') }}">
        @csrf
        <input type="hidden" name="formulario" value="pagar">
        <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="employee_id">
        <input type="hidden" name="expected_total">
        <div class="hoja-cab"><h2 id="pago-titulo">Pagar</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>
        <div class="hoja-cuerpo">
            @if ($errors->any() && $formulario === 'pagar')
                <div class="errores">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <div class="dos">
                <div class="campo-grupo"><label>Desde</label><input class="campo" type="date" name="period_start" value="{{ $de('pagar', 'period_start') }}" required></div>
                <div class="campo-grupo"><label>Hasta</label><input class="campo" type="date" name="period_end" value="{{ $de('pagar', 'period_end') }}" required></div>
            </div>
            <div class="campo-grupo" id="grupo-dias"><label>Días trabajados</label><input class="campo" type="number" name="days" min="0.5" max="31" step="0.5" inputmode="decimal" value="{{ $de('pagar', 'days') }}"></div>

            <div id="extras">
                @foreach ($formulario === 'pagar' ? old('items', []) : [] as $i => $item)
                    <div class="extra">
                        <select class="campo" name="items[{{ $i }}][type]">
                            <option value="extra" @selected(($item['type'] ?? '') === 'extra')>Extra (+)</option>
                            <option value="deduction" @selected(($item['type'] ?? '') === 'deduction')>Rebajo (−)</option>
                        </select>
                        <input class="campo" type="number" name="items[{{ $i }}][amount]" min="1" step="1" inputmode="numeric" placeholder="Monto ₡" value="{{ $item['amount'] ?? '' }}" required>
                        <button type="button" class="quitar" aria-label="Quitar">✕</button>
                        <input class="campo concepto" name="items[{{ $i }}][concept]" maxlength="150" placeholder="Motivo" value="{{ $item['concept'] ?? '' }}" required>
                    </div>
                @endforeach
            </div>
            <template id="molde-extra">
                <div class="extra">
                    <select class="campo" name="items[__i__][type]">
                        <option value="extra">Extra (+)</option>
                        <option value="deduction">Rebajo (−)</option>
                    </select>
                    <input class="campo" type="number" name="items[__i__][amount]" min="1" step="1" inputmode="numeric" placeholder="Monto ₡" required>
                    <button type="button" class="quitar" aria-label="Quitar">✕</button>
                    <input class="campo concepto" name="items[__i__][concept]" maxlength="150" placeholder="Motivo" required>
                </div>
            </template>
            <button type="button" class="pb pb-borde" id="mas-extra">+ Extra o rebajo</button>

            <div class="campo-grupo"><label>Se paga en</label>
                <select class="campo" name="method">
                    @foreach ($metodos as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($de('pagar', 'method', 'cash') === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <label class="marca" id="pago-caja">
                <input type="checkbox" name="from_cash" value="1" @checked($formulario !== 'pagar' || old('from_cash'))> Salió de la caja
            </label>

            <div class="cuenta">
                <div><span>Salario</span><strong id="c-base"></strong></div>
                <div><span>Extras</span><strong id="c-extras"></strong></div>
                <div><span>Rebajos</span><strong id="c-rebajos"></strong></div>
                <div><span>Vales</span><strong id="c-vales"></strong></div>
                <div class="total"><span>A pagar</span><strong id="c-total"></strong></div>
            </div>
        </div>
        <div class="hoja-pie">
            <button class="pb pb-nar" id="confirmar-pago">Confirmar pago</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(() => {
    // Cerrar la ventana lo maneja el script de la pantalla (data-cerrar)
    const $ = (s) => document.querySelector(s);
    const hoja = $('#hoja-pago'), form = $('#form-pago'), lista = $('#extras');
    const plata = (n) => (n < 0 ? '−₡' : '₡') + Math.abs(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    let actual = null, contador = 100;

    function calcular() {
        const dias = parseFloat(form.elements['days'].value) || 0;
        const base = actual.frequency === 'day' ? Math.round(actual.rate * dias) : Number(actual.rate);
        let extras = 0, rebajos = 0;

        lista.querySelectorAll('.extra').forEach((fila) => {
            const monto = parseInt(fila.querySelector('input[type=number]').value, 10) || 0;
            if (fila.querySelector('select').value === 'extra') extras += monto; else rebajos += monto;
        });

        const disponible = base + extras - rebajos;
        const vales = Math.min(Number(actual.due), Math.max(0, disponible));
        const total = disponible - vales;

        $('#c-base').textContent = plata(base);
        $('#c-extras').textContent = plata(extras);
        $('#c-rebajos').textContent = plata(-rebajos);
        $('#c-vales').textContent = plata(-vales);
        $('#c-total').textContent = plata(total);
        form.elements['expected_total'].value = total;
        $('#confirmar-pago').disabled = total < 0;
        $('#pago-caja').hidden = form.elements['method'].value !== 'cash';
    }

    function abrir(datos, conservar) {
        actual = datos;
        if (!conservar) {
            form.querySelector('.errores')?.remove();
            lista.innerHTML = '';
            form.elements['period_start'].value = datos.start;
            form.elements['period_end'].value = datos.end;
            form.elements['days'].value = '';
            form.elements['method'].value = 'cash';
            form.elements['from_cash'].checked = true;
        }
        const porDia = datos.frequency === 'day';
        $('#grupo-dias').hidden = !porDia;
        form.elements['days'].disabled = !porDia;
        form.elements['days'].required = porDia;
        form.elements['employee_id'].value = datos.id;
        $('#pago-titulo').textContent = 'Pagar a ' + datos.name;
        calcular();
        hoja.hidden = false;
        document.documentElement.classList.add('sin-scroll');
        setTimeout(() => hoja.classList.add('abierta'), 20);
    }

    document.querySelectorAll('.btn-pagar').forEach((b) => b.onclick = () => abrir(b.dataset));
    $('#mas-extra').onclick = () => {
        lista.insertAdjacentHTML('beforeend', $('#molde-extra').innerHTML.replaceAll('__i__', contador++));
        calcular();
    };
    lista.onclick = (e) => {
        if (e.target.closest('.quitar')) { e.target.closest('.extra').remove(); calcular(); }
    };
    form.oninput = calcular;
    form.onchange = calcular;
    form.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        if (e.submitter) e.submitter.disabled = true;
    };

    const fallido = [...document.querySelectorAll('.btn-pagar')].find((b) => b.dataset.id === hoja.dataset.reabrir);
    if (fallido) abrir(fallido.dataset, true);
})();
</script>
@endpush