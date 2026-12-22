@php
    $col = fn ($v) => '₡' . number_format((float) $v, 0, ',', '.');
    $metodos = ['cash' => 'Efectivo', 'sinpe' => 'SINPE', 'card' => 'Tarjeta'];
    $cliente = $sale->client->name ?? $sale->customer_name;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket {{ $sale->number }}</title>
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Nunito, Arial, sans-serif; color: #000; background: #D6EEFC; font-size: 12px; }
        .ticket { width: 72mm; margin: 16px auto; padding: 4mm 3mm; background: #fff; }
        .centro { text-align: center; }
        .logo { max-width: 32mm; filter: grayscale(1); }
        h1 { font-size: 15px; margin: 4px 0; }
        .linea { border-top: 1px dashed #000; margin: 6px 0; }
        .fila { display: flex; justify-content: space-between; gap: 8px; }
        .fila span:last-child { text-align: right; white-space: nowrap; }
        .item { margin-bottom: 4px; }
        .total { font-size: 17px; font-weight: 800; }
        .anulada { font-size: 30px; font-weight: 900; border: 3px solid #000; text-align: center; margin: 8px 0; }
        .btn { display: block; width: 72mm; min-height: 44px; margin: 0 auto 16px; border: 0; border-radius: 12px; background: #F58220; color: #1B2A38; font-weight: 800; font-size: 16px; cursor: pointer; }
        @media print {
            body { background: #fff; }
            .ticket { margin: 0 auto; }
            .btn { display: none; }
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="centro">
            <img class="logo" src="{{ asset('images/logo.png') }}" alt="">
            <h1>Cevichería Los Gemelos</h1>
        </div>

        @if ($sale->isVoided())
            <div class="anulada">ANULADA</div>
        @endif

        <div class="linea"></div>
        <div class="fila"><span>Venta</span><span>{{ $sale->number }}</span></div>
        <div class="fila"><span>Fecha</span><span>{{ $sale->sold_at?->format('d/m/Y h:i a') }}</span></div>
        <div class="fila"><span>Cajera</span><span>{{ $sale->user?->name }}</span></div>
        <div class="linea"></div>

        @foreach ($sale->items as $item)
            <div class="item">
                <div>{{ $item->product_name }} {{ $item->variant_name }}</div>
                <div class="fila">
                    <span>{{ (float) $item->quantity }} x {{ $col($item->unit_price) }}</span>
                    <span>{{ $col($item->subtotal) }}</span>
                </div>
            </div>
        @endforeach

        <div class="linea"></div>
        @if ($sale->discount > 0)
            <div class="fila"><span>Subtotal</span><span>{{ $col($sale->subtotal) }}</span></div>
            <div class="fila"><span>Descuento</span><span>-{{ $col($sale->discount) }}</span></div>
        @endif
        <div class="fila total"><span>TOTAL</span><span>{{ $col($sale->total) }}</span></div>
        @if ($sale->returned > 0)
            <div class="fila"><span>Devuelto</span><span>-{{ $col($sale->returned) }}</span></div>
        @endif
        <div class="linea"></div>

        @if ($sale->is_credit)
            <div class="fila"><span>Pago</span><span>Crédito</span></div>
            <div class="fila"><span>Cliente</span><span>{{ $cliente }}</span></div>
        @else
            @foreach ($sale->payments as $pago)
                <div class="fila"><span>{{ $metodos[$pago->method] ?? $pago->method }}</span><span>{{ $col($pago->amount) }}</span></div>
                @if ($pago->currency === 'USD')
                    <div class="fila"><span>Recibido</span><span>${{ number_format((float) $pago->amount_foreign, 2) }}</span></div>
                                        <div class="fila"><span>Tipo de cambio</span><span>₡{{ number_format((float) $pago->exchange_rate, 2, ',', '.') }}</span></div>
                @elseif ($pago->method === 'cash' && $pago->received > 0)
                    <div class="fila"><span>Recibido</span><span>{{ $col($pago->received) }}</span></div>
                @endif
                @if ($pago->change_given > 0)
                    <div class="fila"><span>Vuelto</span><span>{{ $col($pago->change_given) }}</span></div>
                @endif
            @endforeach
        @endif

        <div class="linea"></div>
        <div class="centro">¡Gracias por su compra!</div>
    </div>

    <button type="button" class="btn" onclick="window.print()">Imprimir ticket</button>
</body>
</html>