<?php

namespace App\Services;

use App\Exceptions\SaleException;
use App\Models\CashSession;
use App\Models\Ingredient;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RecipeItem;
use App\Models\Sale;
use App\Models\Client;
use App\Models\CreditPayment;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaleService
{
    /**
     * Crea una venta completa en una sola transacción.
     *
     * $data = [
     *   'items'           => [['variant_id' => 1, 'quantity' => 2], ...],
     *   'payments'        => [['method' => 'cash|sinpe|card', 'currency' => 'CRC|USD',
     *                          'amount' => 5000, 'reference' => null], ...],
     *   'discount'        => 0,
     *   'discount_reason' => null,
     *   'customer_name'   => null,
     *   'notes'           => null,
     * ]
     */
    public function create(User $user, array $data): Sale
    {
        $items = $this->normalizeItems($data['items'] ?? []);

        return DB::transaction(function () use ($user, $data, $items) {
            // 1) Caja abierta del usuario (se bloquea para serializar ventas de esa caja)
            $session = CashSession::where('status', 'open')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $session) {
                throw new SaleException('Abre la caja antes de vender.');
            }

            // 2) Variantes, productos y recetas
            $variantIds = array_keys($items);
            $variants = ProductVariant::whereIn('id', $variantIds)->get()->keyBy('id');
            $recipes = RecipeItem::whereIn('product_variant_id', $variantIds)
                ->get()
                ->groupBy('product_variant_id');

            $ingredientIds = $recipes->flatten()->pluck('ingredient_id')->unique()->sort()->values()->all();
            $ingredients = Ingredient::withTrashed()
                ->whereIn('id', $ingredientIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 3) Líneas de la venta, con precio y costo de receta desde la BD
            $lines = [];
            $subtotal = 0;
            $consumption = []; // ingredient_id => cantidad total a rebajar

            foreach ($items as $variantId => $qty) {
                $variant = $variants->get($variantId);
                $product = $variant ? Product::find($variant->product_id) : null;

                if (! $variant || ! $product || ! $variant->is_active || ! $product->is_active) {
                    throw new SaleException('Un producto de la cuenta ya no está disponible. Quítalo e intenta de nuevo.');
                }

                $unitCost = 0;
                foreach ($recipes->get($variantId, collect()) as $r) {
                    $ing = $ingredients->get($r->ingredient_id);
                    $unitCost += (float) $r->quantity * (float) ($ing->cost ?? 0);
                    $consumption[$r->ingredient_id] = ($consumption[$r->ingredient_id] ?? 0) + ((float) $r->quantity * $qty);
                }

                $lineSubtotal = round((float) $variant->price * $qty, 2);
                $subtotal += $lineSubtotal;

                $lines[] = [
                    'variant' => $variant,
                    'product_name' => $product->name,
                    'quantity' => $qty,
                    'unit_price' => (float) $variant->price,
                    'unit_cost' => round($unitCost, 2),
                    'subtotal' => $lineSubtotal,
                ];
            }

            // 4) Descuento
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $reason = trim((string) ($data['discount_reason'] ?? ''));

            if ($discount < 0) {
                throw new SaleException('El descuento no es válido.');
            }
            if ($discount > 0) {
                if (! $user->canGiveDiscount()) {
                    throw new SaleException('No tienes permiso para dar descuentos.');
                }
                if ($reason === '') {
                    throw new SaleException('Escribe el motivo del descuento.');
                }
                if ($discount > $subtotal) {
                    throw new SaleException('El descuento no puede ser mayor al subtotal.');
                }
            }

            $total = round($subtotal - $discount, 2);

                   // 5) Pagos o fiado (la venta fiada no crea pagos)
            $client = empty($data['client_id'])
                ? null
                : $this->creditClient((int) $data['client_id'], $total);

            $payments = $client ? [] : $this->buildPayments($data['payments'] ?? [], $total);

            // 6) Venta
            $sale = Sale::forceCreate([
                'number' => $this->nextNumber(),
                'user_id' => $user->id,
                'cash_session_id' => $session->id,
                                'customer_name' => $client ? $client->name : $this->clean($data['customer_name'] ?? null),
                'client_id' => $client?->id,
                'is_credit' => $client !== null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_reason' => $discount > 0 ? $reason : null,
                'tax' => 0,
                'total' => $total,
                'status' => Sale::COMPLETED,
                'sold_at' => now(),
                'notes' => $this->clean($data['notes'] ?? null),
            ]);

            foreach ($lines as $l) {
                SaleItem::forceCreate([
                    'sale_id' => $sale->id,
                    'product_variant_id' => $l['variant']->id,
                    'product_name' => $l['product_name'],
                    'variant_name' => $l['variant']->name,
                    'quantity' => $l['quantity'],
                    'unit_price' => $l['unit_price'],
                    'unit_cost' => $l['unit_cost'],
                    'subtotal' => $l['subtotal'],
                ]);
            }

            foreach ($payments as $p) {
                Payment::forceCreate($p + ['sale_id' => $sale->id]);
            }

            // 7) Rebajar stock y registrar movimientos (una fila por ingrediente)
            ksort($consumption);
            foreach ($consumption as $ingredientId => $quantity) {
                $ing = $ingredients->get($ingredientId);
                $ing->stock = (float) $ing->stock - $quantity;
                $ing->save();

                StockMovement::forceCreate([
                    'ingredient_id' => $ing->id,
                    'type' => StockMovement::SALE,
                    'quantity' => -$quantity,
                    'stock_after' => $ing->stock,
                    'unit_cost' => $ing->cost,
                    'user_id' => $user->id,
                    'reference_type' => $sale->getMorphClass(),
                    'reference_id' => $sale->id,
                    'notes' => 'Venta #' . $sale->number,
                ]);
            }

            return $sale->fresh();
        });
    }

    /**
     * Anula una venta y devuelve los ingredientes al stock.
     * Solo mientras la caja de esa venta siga abierta.
     */
    public function void(Sale $sale, User $user, string $reason): Sale
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new SaleException('Escribe el motivo de la anulación.');
        }

        return DB::transaction(function () use ($sale, $user, $reason) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($sale->status === Sale::VOIDED) {
                throw new SaleException('Esta venta ya estaba anulada.');
            }

            $session = CashSession::lockForUpdate()->find($sale->cash_session_id);
            if (! $session || $session->status !== 'open') {
                throw new SaleException('No se puede anular: la caja de esa venta ya está cerrada.');
            }

                        if (CreditPayment::where('sale_id', $sale->id)->whereNull('voided_at')->exists()) {
                throw new SaleException('Esta venta a crédito tiene abonos. Anula primero los abonos.');
            }

            if ($sale->returns()->exists()) {
                throw new SaleException('Esta venta tiene devoluciones: ya no se puede anular completa.');
            }

                        // No se puede anular si el efectivo de esa venta ya salió de la caja
            $efectivo = Payment::where('sale_id', $sale->id)->where('method', Payment::CASH)->get();
            $dolares = $efectivo->where('currency', Payment::USD);

            $colones = (float) $efectivo->where('currency', Payment::CRC)->sum('amount')
                - (float) $dolares->sum('change_given');

            if ($colones > 0) {
                app(CashService::class)->ensureFunds($session->id, $colones, 'reason');
            }

            if ($dolares->isNotEmpty()) {
                app(CashService::class)->ensureFunds($session->id, (float) $dolares->sum('amount_foreign'), 'reason', 'USD');
            }

            $moves = StockMovement::where('type', StockMovement::SALE)
                ->where('reference_type', $sale->getMorphClass())
                ->where('reference_id', $sale->id)
                ->orderBy('ingredient_id')
                ->get();

            foreach ($moves as $m) {
                $ing = Ingredient::withTrashed()->lockForUpdate()->find($m->ingredient_id);
                if (! $ing) {
                    continue;
                }

                $back = -1 * (float) $m->quantity; // lo que salió, ahora vuelve
                $ing->stock = (float) $ing->stock + $back;
                $ing->save();

                StockMovement::forceCreate([
                    'ingredient_id' => $ing->id,
                    'type' => StockMovement::VOID,
                    'quantity' => $back,
                    'stock_after' => $ing->stock,
                    'unit_cost' => $ing->cost,
                    'user_id' => $user->id,
                    'reference_type' => $sale->getMorphClass(),
                    'reference_id' => $sale->id,
                    'notes' => 'Anulación de venta #' . $sale->number,
                ]);
            }

            $sale->forceFill([
                'status' => Sale::VOIDED,
                'voided_at' => now(),
                'voided_by' => $user->id,
                'void_reason' => $reason,
            ])->save();

            return $sale->fresh();
        });
    }

    // ---------------------------------------------------------------

    private function normalizeItems(array $raw): array
    {
        $items = [];
        foreach ($raw as $row) {
            $id = (int) ($row['variant_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);

            if ($id <= 0 || $qty < 1 || $qty > 99) {
                throw new SaleException('La cuenta tiene un producto o cantidad no válida.');
            }
            $items[$id] = ($items[$id] ?? 0) + $qty;
        }

        if (! $items) {
            throw new SaleException('Agrega al menos un producto a la cuenta.');
        }

        return $items;
    }

    /**
     * Convierte los pagos recibidos en filas de payments.
     * 'amount' es lo recibido: colones si currency=CRC, dólares si currency=USD.
     * El vuelto se da en colones y se descuenta del efectivo recibido.
     */
    private function buildPayments(array $raw, float $total): array
    {
        $entries = [];
        $tendered = 0;
        $cashTendered = 0;

        foreach ($raw as $row) {
            $method = (string) ($row['method'] ?? '');
            $currency = strtoupper((string) ($row['currency'] ?? Payment::CRC));
            $amount = round((float) ($row['amount'] ?? 0), 2);

            if ($amount <= 0) {
                continue;
            }
            if (! in_array($method, [Payment::CASH, Payment::SINPE, Payment::CARD], true)) {
                throw new SaleException('Hay una forma de pago no válida.');
            }

            $usd = null;
            $rate = null;
            $colones = $amount;

            if ($currency === Payment::USD) {
                $method = Payment::CASH;
                $rate = (float) Setting::get('exchange_rate_buy', 0);
                if ($rate <= 0) {
                    throw new SaleException('No hay tipo de cambio configurado. Pídele a la administradora que lo escriba en Ajustes.');
                }
                $usd = $amount;
                $colones = round($usd * $rate);
            } elseif ($currency !== Payment::CRC) {
                throw new SaleException('Hay una moneda no válida.');
            }

            $entries[] = [
                'method' => $method,
                'currency' => $currency,
                'amount_foreign' => $usd,
                'exchange_rate' => $rate,
                'received' => $colones,
                'reference' => $this->clean($row['reference'] ?? null),
            ];

            $tendered += $colones;
            if ($method === Payment::CASH) {
                $cashTendered += $colones;
            }
        }

        if (! $entries) {
            throw new SaleException('Registra al menos un pago.');
        }

        if ($tendered + 0.001 < $total) {
            throw new SaleException('Los pagos no cubren el total. Faltan ' . $this->money($total - $tendered) . '.');
        }

        $change = round($tendered - $total, 2);
        if ($change > $cashTendered + 0.001) {
            throw new SaleException('Lo recibido por SINPE o tarjeta no puede ser mayor al total: no hay vuelto para eso.');
        }

        // El vuelto sale primero del efectivo en colones, luego del de dólares
        usort($entries, function ($a, $b) {
            $ra = ($a['method'] === Payment::CASH ? 0 : 1) + ($a['currency'] === Payment::USD ? 0.5 : 0);
            $rb = ($b['method'] === Payment::CASH ? 0 : 1) + ($b['currency'] === Payment::USD ? 0.5 : 0);
            return $ra <=> $rb;
        });

        $rows = [];
        foreach ($entries as $e) {
            $given = 0;
            if ($e['method'] === Payment::CASH && $change > 0) {
                $given = min($change, $e['received']);
                $change = round($change - $given, 2);
            }

            $rows[] = [
                'method' => $e['method'],
                'currency' => $e['currency'],
                'amount' => round($e['received'] - $given, 2),
                'amount_foreign' => $e['amount_foreign'],
                'exchange_rate' => $e['exchange_rate'],
                'received' => $e['received'],
                'change_given' => $given,
                'reference' => $e['reference'],
            ];
        }

        return $rows;
    }

        /** Cliente que puede llevar fiado este monto. */
    private function creditClient(int $id, float $total): Client
    {
        // Se bloquea para que dos ventas a la vez no pasen el límite
        $client = Client::lockForUpdate()->find($id);

        if (! $client || ! $client->is_active) {
            throw new SaleException('Ese cliente no está disponible para crédito.');
        }

        if ($client->credit_limit !== null) {
            $debt = (float) Sale::owing()
                ->where('client_id', $client->id)
                ->sum(DB::raw('total - returned - credit_paid'));

            $available = max(0, (float) $client->credit_limit - $debt);

            if ($total > $available + 0.001) {
                throw new SaleException('Pasa el límite de crédito. Disponible: ' . $this->money($available) . '.');
            }
        }

        return $client;
    }

    private function nextNumber(): int
    {
        $last = Sale::lockForUpdate()->orderByDesc('id')->value('number');

        return ((int) $last) + 1;
    }

    private function clean(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }

    private function money(float $n): string
    {
        return '₡' . number_format($n, 0, ',', '.');
    }
}