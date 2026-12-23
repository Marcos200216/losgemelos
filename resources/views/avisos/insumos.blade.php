<div style="font-family:Arial,sans-serif;color:#1B2A38;max-width:480px;margin:auto">
    <div style="background:#FFC400;color:#1B2A38;padding:16px;border-radius:12px">
        <div style="font-size:18px;font-weight:bold">Insumos por acabarse</div>
        <div style="font-size:13px">{{ $fecha }}</div>
    </div>

    @foreach ($insumos as $insumo)
        <p style="font-size:14px">
            <b>{{ $insumo->name }}:</b> quedan {{ (float) $insumo->stock }} {{ $insumo->unit }}
            (mínimo {{ (float) $insumo->min_stock }})
        </p>
    @endforeach
</div>