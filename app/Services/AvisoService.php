<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Ingredient;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AvisoService
{
    public function cierreDeCaja(int $sessionId): bool
    {
        try {
            $session = CashSession::query()->where('status', 'closed')->where('id', $sessionId)->first();

            if (! $session) {
                return false;
            }

            $r = app(CashService::class)->summary($session);
            $ventas = Sale::query()->where('cash_session_id', $sessionId)->where('status', Sale::COMPLETED);

            $html = view('avisos.cierre', [
                'fecha' => Carbon::parse($session->closed_at)->format('d/m/Y h:i a'),
                'quien' => (string) User::query()->where('id', $session->closed_by)->value('name'),
                'notas' => $session->notes,
                'secciones' => [
                    'Resultado' => [
                        'Colones' => $this->diferencia((float) $session->difference, '₡', 0),
                        'Dólares' => $this->diferencia((float) $session->counted_usd - (float) $session->expected_usd, '$', 2),
                        'Efectivo esperado' => $this->colones($r['expected_cash']),
                        'Efectivo contado' => $this->colones((float) $session->counted_cash),
                    ],
                    'Ventas' => [
                        'Cantidad' => (string) (clone $ventas)->count(),
                        'Total vendido' => $this->colones((float) (clone $ventas)->sum('total')),
                    ],
                    'Formas de pago' => [
                        'Efectivo en colones' => $this->colones($r['sales_cash']),
                        'Efectivo en dólares' => '$' . number_format($r['sales_usd'], 2, ',', '.'),
                        'SINPE' => $this->colones($r['sinpe']),
                        'Tarjeta' => $this->colones($r['card']),
                        'Cobros de Crédito' => $this->colones($r['cobros_cash'] + $r['cobros_sinpe'] + $r['cobros_transfer']),
                    ],
                    'Salidas' => [
                        'Gastos' => $this->colones($r['expenses']),
                        'Compras de contado' => $this->colones($r['purchases']),
                        'Abonos a proveedores' => $this->colones($r['abonos']),
                        'Vales y planillas' => $this->colones($r['advances'] + $r['payrolls']),
                        'Devoluciones' => $this->colones($r['refunds']),
                    ],
                ],
                'insumos' => Ingredient::query()
                    ->where('is_active', true)
                    ->whereColumn('stock', '<=', 'min_stock')
                    ->orderBy('name')
                    ->get(),
            ])->render();

                     return $this->enviar('Cierre de caja ' . Carbon::parse($session->closed_at)->format('d/m/Y h:i a'), $html);
        } catch (Throwable $e) {
            Log::warning('No se pudo armar el aviso de cierre: ' . $e->getMessage());

            return false;
        }
    }

        public function ventaAnulada(int $saleId): bool
    {
        try {
            $sale = Sale::query()->where('status', Sale::VOIDED)->where('id', $saleId)->first();

            if (! $sale) {
                return false;
            }

            $numero = (string) $sale->number;

            $html = view('avisos.anulacion', [
                'numero' => $numero,
                'fecha' => Carbon::parse($sale->voided_at)->format('d/m/Y h:i a'),
                'monto' => $this->colones((float) $sale->total),
                'quien' => (string) User::query()->where('id', $sale->voided_by)->value('name'),
                'motivo' => (string) $sale->void_reason,
            ])->render();

            return $this->enviar('Venta anulada ' . $numero, $html);
        } catch (Throwable $e) {
            Log::warning('No se pudo armar el aviso de anulación: ' . $e->getMessage());

            return false;
        }
    }

        public function devolucion(int $returnId): bool
    {
        try {
            $dev = \App\Models\SaleReturn::query()->where('id', $returnId)->first();

            if (! $dev) {
                return false;
            }

            $numero = (string) Sale::query()->where('id', $dev->sale_id)->value('number');
            $productos = [];

            foreach (\App\Models\SaleReturnItem::query()->where('sale_return_id', $returnId)->get() as $linea) {
                $item = \App\Models\SaleItem::query()->where('id', $linea->sale_item_id)->first();
                $nombre = $item ? trim($item->product_name . ' ' . $item->variant_name) : 'Producto';
                $productos[] = (int) $linea->quantity . ' x ' . $nombre;
            }

            $html = view('avisos.devolucion', [
                'numero' => $numero,
                'fecha' => Carbon::parse($dev->created_at)->format('d/m/Y h:i a'),
                'monto' => $this->colones((float) $dev->amount),
                'efectivo' => $this->colones((float) $dev->cash_refund),
                'productos' => $productos,
                'quien' => (string) User::query()->where('id', $dev->user_id)->value('name'),
                'motivo' => (string) $dev->reason,
                'inventario' => $dev->restock ? 'Sí' : 'No',
            ])->render();

            return $this->enviar('Devolución de venta ' . $numero, $html);
        } catch (Throwable $e) {
            Log::warning('No se pudo armar el aviso de devolución: ' . $e->getMessage());

            return false;
        }
    }

        public function insumosAlMinimo(int $saleId): bool
    {
        try {
            $movimientos = \App\Models\StockMovement::query()
                ->where('type', \App\Models\StockMovement::SALE)
                ->where('reference_type', (new Sale())->getMorphClass())
                ->where('reference_id', $saleId)
                ->get();

            $insumos = [];

            foreach ($movimientos as $mov) {
                $insumo = Ingredient::query()->where('is_active', true)->where('id', $mov->ingredient_id)->first();

                if (! $insumo) {
                    continue;
                }

                $minimo = (float) $insumo->min_stock;
                $despues = (float) $mov->stock_after;
                $antes = round($despues - (float) $mov->quantity, 3);

                if ($antes > $minimo && $despues <= $minimo) {
                    $insumos[] = $insumo;
                }
            }

            if (! $insumos) {
                return false;
            }

            $html = view('avisos.insumos', [
                'fecha' => Carbon::now()->format('d/m/Y h:i a'),
                'insumos' => $insumos,
            ])->render();

            $nombres = implode(', ', array_map(fn ($i) => $i->name, $insumos));

            return $this->enviar('Por acabarse: ' . $nombres, $html);
        } catch (Throwable $e) {
            Log::warning('No se pudo armar el aviso de insumos: ' . $e->getMessage());

            return false;
        }
    }

    public function enviar(string $asunto, string $html): bool
    {
        $clave = (string) config('services.brevo.key');
        $de = (string) config('services.brevo.from');
        $para = (string) config('services.brevo.to');

        if ($clave === '' || $de === '' || $para === '') {
            Log::warning('Aviso no enviado: falta configurar Brevo.');

            return false;
        }

        try {
            /** @var \Illuminate\Http\Client\Response $respuesta */
            $respuesta = Http::withHeaders(['api-key' => $clave])
                ->acceptJson()
                ->timeout(10)
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => ['name' => 'Cevichería Los Gemelos', 'email' => $de],
                    'to' => [['email' => $para]],
                    'subject' => $asunto,
                    'htmlContent' => $html,
                ]);

            if ($respuesta->successful()) {
                return true;
            }

            Log::warning('Brevo rechazó el aviso: ' . $respuesta->status() . ' ' . $respuesta->body());
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar el aviso: ' . $e->getMessage());
        }

        return false;
    }

    private function colones(float $monto): string
    {
        return '₡' . number_format($monto, 0, ',', '.');
    }

    private function diferencia(float $monto, string $simbolo, int $decimales): string
    {
        if (abs($monto) < ($decimales === 0 ? 0.5 : 0.01)) {
            return 'Cuadra';
        }

        return ($monto < 0 ? 'Faltan ' : 'Sobran ') . $simbolo . number_format(abs($monto), $decimales, ',', '.');
    }
}