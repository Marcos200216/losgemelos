<?php

namespace App\Services;

use App\Exceptions\SaleException;
use App\Models\CashSession;
use App\Models\Ingredient;
use App\Models\RecipeItem;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaleReturnService
{
    public function __construct(private CashService $cash) {}

    /** $quantities = [sale_item_id => cantidad a devolver] */
    public function create(Sale $sale, User $user, array $quantities, string $reason, bool $restock): SaleReturn
    {
        $reason = trim($reason);
        $quantities = array_filter(array_map('intval', $quantities), fn ($q) => $q > 0);

        if ($reason === '') {
            throw new SaleException('Escribe el motivo de la devolución.');
        }
        if (! $quantities) {
            throw new SaleException('Elige al menos un producto para devolver.');
        }

        return DB::transaction(function () use ($sale, $user, $quantities, $reason, $restock) {
            $session = CashSession::lockForUpdate()->find($sale->cash_session_id);
            if (! $session || $session->status !== 'open') {
                throw new SaleException('No se puede devolver: la caja de esa venta ya está cerrada.');
            }

            $sale = Sale::lockForUpdate()->findOrFail($sale->id);
            if ($sale->isVoided()) {
                throw new SaleException('Esta venta está anulada.');
            }

            $items = $sale->items()->get()->keyBy('id');
            $antes = SaleReturnItem::whereIn('sale_item_id', $items->keys())->get()
                ->groupBy('sale_item_id')->map(fn ($g) => (int) $g->sum('quantity'));

            // Si hubo descuento, se devuelve en la misma proporción
            $factor = (float) $sale->subtotal > 0 ? (float) $sale->total / (float) $sale->subtotal : 0;
            $disponible = round((float) $sale->total - (float) $sale->returned, 2);
            $lineas = [];
            $monto = 0;

            foreach ($quantities as $id => $qty) {
                $item = $items->get($id);
                if (! $item || $qty > (int) $item->quantity - ($antes[$id] ?? 0)) {
                    throw new SaleException('Esa cantidad ya no se puede devolver.');
                }
                $valor = min(round((float) $item->unit_price * $qty * $factor), $disponible - $monto);
                $monto += $valor;
                $lineas[] = ['item' => $item, 'quantity' => $qty, 'amount' => $valor];
            }

            // Si se devolvió todo, el redondeo se ajusta para cuadrar exacto
            $quedan = $items->sum(fn ($i) => (int) $i->quantity - ($antes[$i->id] ?? 0)) - array_sum($quantities);
            if ($quedan === 0) {
                $ultima = array_key_last($lineas);
                $lineas[$ultima]['amount'] += $disponible - $monto;
                $monto = $disponible;
            }

            // En crédito primero baja la deuda; solo se devuelve lo pagado de más
            $efectivo = $sale->is_credit ? max(0, round($monto - $sale->balance(), 2)) : $monto;

            if ($efectivo > 0) {
                $this->cash->ensureFunds($session->id, $efectivo, 'reason');
            }

            $devolucion = SaleReturn::forceCreate([
                'sale_id' => $sale->id,
                'user_id' => $user->id,
                'cash_session_id' => $session->id,
                'reason' => $reason,
                'amount' => $monto,
                'cash_refund' => $efectivo,
                'restock' => $restock,
            ]);

            foreach ($lineas as $l) {
                SaleReturnItem::forceCreate([
                    'sale_return_id' => $devolucion->id,
                    'sale_item_id' => $l['item']->id,
                    'quantity' => $l['quantity'],
                    'amount' => $l['amount'],
                ]);
            }

            $sale->forceFill([
                'returned' => (float) $sale->returned + $monto,
                'credit_paid' => $sale->is_credit ? (float) $sale->credit_paid - $efectivo : $sale->credit_paid,
            ])->save();

            if ($restock) {
                $this->restock($sale, $user, $lineas);
            }

            return $devolucion;
        });
    }

    private function restock(Sale $sale, User $user, array $lineas): void
    {
        $volver = [];
        foreach ($lineas as $l) {
            foreach (RecipeItem::where('product_variant_id', $l['item']->product_variant_id)->get() as $r) {
                $volver[$r->ingredient_id] = ($volver[$r->ingredient_id] ?? 0) + (float) $r->quantity * $l['quantity'];
            }
        }
        ksort($volver);

        foreach ($volver as $ingredientId => $cantidad) {
            $ing = Ingredient::withTrashed()->lockForUpdate()->find($ingredientId);

            // Nunca devolver más de lo que esta venta gastó
            $gastado = -1 * (float) StockMovement::where('reference_type', $sale->getMorphClass())
                ->where('reference_id', $sale->id)
                ->where('ingredient_id', $ingredientId)
                ->sum('quantity');
            $cantidad = min($cantidad, $gastado);

            if (! $ing || $cantidad <= 0) {
                continue;
            }

            $ing->stock = (float) $ing->stock + $cantidad;
            $ing->save();

            StockMovement::forceCreate([
                'ingredient_id' => $ing->id,
                'type' => StockMovement::VOID,
                'quantity' => $cantidad,
                'stock_after' => $ing->stock,
                'unit_cost' => $ing->cost,
                'user_id' => $user->id,
                'reference_type' => $sale->getMorphClass(),
                'reference_id' => $sale->id,
                'notes' => 'Devolución de venta #' . $sale->number,
            ]);
        }
    }
}