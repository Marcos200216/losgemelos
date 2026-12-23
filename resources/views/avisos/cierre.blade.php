<div style="font-family:Arial,sans-serif;color:#1B2A38;max-width:480px;margin:auto">
    <div style="background:#0B4F8A;color:#ffffff;padding:16px;border-radius:12px">
        <div style="font-size:18px;font-weight:bold">Cierre de caja</div>
        <div style="font-size:13px">{{ $fecha }} · {{ $quien }}</div>
    </div>

    @foreach ($secciones as $titulo => $filas)
        <h3 style="color:#0B4F8A;margin:20px 0 6px">{{ $titulo }}</h3>
        <table width="100%" cellpadding="6" style="border-collapse:collapse;font-size:14px">
            @foreach ($filas as $nombre => $valor)
                <tr>
                    <td style="border-bottom:1px solid #D6EEFC">{{ $nombre }}</td>
                    <td align="right" style="border-bottom:1px solid #D6EEFC"><b>{{ $valor }}</b></td>
                </tr>
            @endforeach
        </table>
    @endforeach

    @if ($notas)
        <p style="font-size:14px"><b>Nota:</b> {{ $notas }}</p>
    @endif

    <h3 style="color:#0B4F8A;margin:20px 0 6px">Insumos por acabarse</h3>
    @forelse ($insumos as $insumo)
        <div style="font-size:14px;padding:4px 0">
            {{ $insumo->name }}: <b>{{ (float) $insumo->stock }} {{ $insumo->unit }}</b>
            (mínimo {{ (float) $insumo->min_stock }})
        </div>
    @empty
        <div style="font-size:14px">Todo está sobre el mínimo.</div>
    @endforelse
</div>