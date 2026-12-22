<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\InventoryPeriod;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /** Resumen del periodo, por ingrediente. */
    public function rows(InventoryPeriod $period): array
    {
        $movements = StockMovement::where('id', '>', $period->start_movement_id)->get()->groupBy('ingredient_id');
        $rows = [];

        foreach (Ingredient::withTrashed()->orderBy('name')->get() as $i) {
            $list = $movements->get($i->id, collect());

            if ($list->isEmpty() && (! $i->is_active || $i->trashed())) {
                continue;
            }

            $sum = ['purchases' => 0, 'entries' => 0, 'sold' => 0, 'waste' => 0, 'adjustments' => 0];

            foreach ($list as $m) {
                $q = (float) $m->quantity;
                $isPurchase = $m->type === StockMovement::PURCHASE
                    || ($m->type === StockMovement::VOID && stripos((string) $m->reference_type, 'purchase') !== false);

                if ($isPurchase) {
                    $sum['purchases'] += $q;
                } elseif ($m->type === StockMovement::ENTRY) {
                    $sum['entries'] += $q;
                } elseif ($m->type === StockMovement::WASTE) {
                    $sum['waste'] -= $q;
                } elseif ($m->type === StockMovement::ADJUSTMENT) {
                    $sum['adjustments'] += $q;
                } else {
                    $sum['sold'] -= $q; // ventas y sus anulaciones
                }
            }

            $rows[$i->id] = array_map(fn ($n) => round($n, 3), $sum) + [
                'ingredient_id' => $i->id,
                'opening' => round((float) $i->stock - (float) $list->sum('quantity'), 3),
                'expected' => round((float) $i->stock, 3),
                'unit_cost' => (float) $i->cost,
            ];
        }

        return $rows;
    }

        public function canClose(InventoryPeriod $period): bool
    {
        return StockMovement::where('id', '>', $period->start_movement_id)
            ->where(fn ($q) => $q
                ->whereIn('type', [StockMovement::ENTRY, StockMovement::PURCHASE])
                ->orWhere(fn ($v) => $v->where('type', StockMovement::VOID)
                    ->where('reference_type', \App\Models\Purchase::class)))
            ->sum('quantity') > 0;
    }

    /** Ingreso: cada línea trae ingredient_id, o name, unit y min_stock si es nuevo. */
    public function entry(array $lines, int $userId, ?string $notes = null): void
    {
        DB::transaction(function () use ($lines, $userId, $notes) {
            $period = InventoryPeriod::current();

            foreach ($lines as $line) {
                $item = empty($line['ingredient_id'])
                    ? Ingredient::create([
                        'name' => $line['name'],
                        'unit' => $line['unit'],
                        'stock' => 0,
                        'min_stock' => $line['min_stock'] ?? 0,
                        'cost' => 0,
                        'is_active' => true,
                    ])
                    : Ingredient::lockForUpdate()->findOrFail($line['ingredient_id']);

                $this->apply($item, StockMovement::ENTRY, (float) $line['quantity'], $period, $userId, $notes);
            }
        }, 3);
    }

    /** Conteo general: $counts = [ingredient_id => cantidad]. Cierra el periodo. */
    public function close(array $counts, int $userId, ?string $notes = null): InventoryPeriod
    {
        $counts = array_filter($counts, fn ($v) => $v !== null && $v !== '');

        if (! $counts) {
            throw ValidationException::withMessages(['counts' => 'Contá al menos un ingrediente.']);
        }

        return DB::transaction(function () use ($counts, $userId, $notes) {
            $period = InventoryPeriod::lockForUpdate()->findOrFail(InventoryPeriod::current()->id);

            if ($period->closed_at) {
                throw ValidationException::withMessages(['counts' => 'Este periodo ya fue cerrado.']);
            }

                        if (! $this->canClose($period)) {
                throw ValidationException::withMessages(['counts' => 'Primero registrá un ingreso o una compra.']);
            }

            $ingredients = Ingredient::withTrashed()->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($this->rows($period) as $id => $row) {
                $counted = isset($counts[$id]) ? round((float) $counts[$id], 3) : null;
                $difference = $counted === null ? null : round($counted - $row['expected'], 3);

                if ($difference) {
                    $this->apply($ingredients[$id], StockMovement::ADJUSTMENT, $difference, $period, $userId, 'Conteo general');
                }

                $period->items()->create($row + ['counted' => $counted, 'difference' => $difference]);
            }

            $period->update([
                'closed_at' => now(),
                'closed_by' => $userId,
                'notes' => $notes,
                'end_movement_id' => StockMovement::max('id') ?? 0,
            ]);

            InventoryPeriod::current(); // abre el siguiente

            return $period;
        }, 3);
    }

    private function apply(Ingredient $item, string $type, float $quantity, InventoryPeriod $period, int $userId, ?string $notes): void
    {
        $item->update(['stock' => round((float) $item->stock + $quantity, 3)]);

        $item->movements()->create([
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $item->stock,
            'unit_cost' => $item->cost,
            'user_id' => $userId,
            'reference_type' => $period->getMorphClass(),
            'reference_id' => $period->id,
            'notes' => $notes,
        ]);
    }
}