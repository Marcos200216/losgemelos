<div style="font-family:Arial,sans-serif;color:#1B2A38;max-width:480px;margin:auto">
    <div style="background:#F58220;color:#1B2A38;padding:16px;border-radius:12px">
        <div style="font-size:18px;font-weight:bold">Devolución</div>
        <div style="font-size:13px">Venta {{ $numero }} · {{ $fecha }}</div>
    </div>

    <p style="font-size:24px;font-weight:bold;margin:20px 0 8px">{{ $monto }}</p>

    @foreach ($productos as $producto)
        <div style="font-size:14px;padding:2px 0">{{ $producto }}</div>
    @endforeach

    <p style="font-size:14px"><b>Efectivo entregado:</b> {{ $efectivo }}</p>
    <p style="font-size:14px"><b>Devolvió:</b> {{ $quien }}</p>
    <p style="font-size:14px"><b>Motivo:</b> {{ $motivo }}</p>
    <p style="font-size:14px"><b>Regresó al inventario:</b> {{ $inventario }}</p>
</div>