<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\InventoryService;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $ingredients = Ingredient::active()
            ->with(['movements' => fn ($q) => $q->with('user')->latest('id')->limit(8)])
            ->orderBy('name')
            ->get()
            ->sortBy(fn ($i) => $i->stock <= 0 ? 0 : ($i->isLow() ? 1 : 2))
            ->values();

        $isAdmin = $request->user()->role === 'admin';

        return view('inventario.index', [
            'ingredients' => $ingredients,
            'isAdmin' => $isAdmin,
                        'canClose' => app(InventoryService::class)->canClose(\App\Models\InventoryPeriod::current()),
                        'periods' => \App\Models\InventoryPeriod::whereNotNull('closed_at')
                ->with('items.ingredient', 'closer')
                ->latest('id')
                ->get(),
                        'boughtToday' => StockMovement::whereDate('created_at', today())
                ->where('reference_type', \App\Models\Purchase::class)
                ->selectRaw('ingredient_id, SUM(quantity) as qty')
                ->groupBy('ingredient_id')
                ->pluck('qty', 'ingredient_id'),
            'total' => $ingredients->count(),
            'low' => $ingredients->filter(fn ($i) => $i->stock > 0 && $i->isLow())->count(),
            'out' => $ingredients->filter(fn ($i) => $i->stock <= 0)->count(),
            'value' => $isAdmin
                ? $ingredients->sum(fn ($i) => max(0, (float) $i->stock) * (float) $i->cost)
                : null,
        ]);
    }

    public function count(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:255'],
            'token' => ['required', 'uuid'],
        ], [
            'quantity.required' => 'Escribí cuánto hay.',
            'quantity.numeric' => 'La cantidad debe ser un número.',
            'quantity.min' => 'La cantidad no puede ser negativa.',
            'quantity.max' => 'La cantidad es demasiado grande.',
            'notes.max' => 'La nota es muy larga.',
        ]);

        $changed = $this->move($request, $ingredient, $data['token'], StockMovement::ADJUSTMENT,
            fn ($stock) => round((float) $data['quantity'] - $stock, 3),
            $data['notes'] ?? null);

        return redirect()->route('inventory.index')
            ->with('ok', $changed ? 'Conteo guardado.' : 'No hubo cambios.');
    }

    public function waste(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:99999999'],
            'reason' => ['required', 'in:Vencido,Dañado,Derramado,Otro'],
            'notes' => ['nullable', 'required_if:reason,Otro', 'string', 'max:200'],
            'token' => ['required', 'uuid'],
        ], [
            'quantity.required' => 'Escribí cuánto se perdió.',
            'quantity.numeric' => 'La cantidad debe ser un número.',
            'quantity.min' => 'La cantidad debe ser mayor a cero.',
            'quantity.max' => 'La cantidad es demasiado grande.',
            'reason.required' => 'Elegí el motivo.',
            'reason.in' => 'Motivo no válido.',
            'notes.required_if' => 'Explicá el motivo.',
            'notes.max' => 'La nota es muy larga.',
        ]);

        $note = $data['reason'] . (empty($data['notes']) ? '' : ': ' . $data['notes']);

        $this->move($request, $ingredient, $data['token'], StockMovement::WASTE,
            function ($stock) use ($data) {
                if ((float) $data['quantity'] > $stock) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Es más de lo que hay. Hacé primero un conteo.',
                    ]);
                }

                return -round((float) $data['quantity'], 3);
            },
            $note);

        return redirect()->route('inventory.index')->with('ok', 'Merma registrada.');
    }

        public function entry(Request $request, InventoryService $service)
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:200'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.ingredient_id' => ['nullable', 'exists:ingredients,id,deleted_at,NULL'],
            'lines.*.name' => ['nullable', 'required_without:lines.*.ingredient_id', 'string', 'max:120', 'distinct', 'unique:ingredients,name'],
            'lines.*.unit' => ['nullable', 'required_without:lines.*.ingredient_id', 'in:g,ml,und'],
            'lines.*.min_stock' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:99999999'],
        ], [
            'lines.required' => 'Agregá al menos un ingrediente.',
            'lines.*.name.required_without' => 'Escribí el nombre del ingrediente nuevo.',
            'lines.*.name.unique' => 'Ya existe un ingrediente con ese nombre.',
            'lines.*.name.distinct' => 'Hay un nombre repetido.',
            'lines.*.unit.required_without' => 'Elegí la unidad.',
            'lines.*.quantity.required' => 'Falta una cantidad.',
            'lines.*.quantity.min' => 'La cantidad debe ser mayor a cero.',
        ]);

        $this->once($data['token'], fn () => $service->entry($data['lines'], $request->user()->id, $data['notes'] ?? null));

        return redirect()->route('inventory.index')->with('ok', 'Ingreso guardado.');
    }

    public function close(Request $request, InventoryService $service)
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:200'],
            'counts' => ['required', 'array'],
            'counts.*' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'counts.required' => 'Contá al menos un ingrediente.',
            'counts.*.numeric' => 'Las cantidades deben ser números.',
            'counts.*.min' => 'No puede haber cantidades negativas.',
        ]);

        $this->once($data['token'], fn () => $service->close($data['counts'], $request->user()->id, $data['notes'] ?? null));

        return redirect()->route('inventory.index')->with('ok', 'Inventario cerrado.');
    }

    private function once(string $token, callable $action): void
    {
        $key = 'inventory:' . $token;

        if (! Cache::add($key, true, now()->addMinutes(10))) {
            return; // doble clic: ya se guardó
        }

        try {
            $action();
        } catch (\Throwable $e) {
            Cache::forget($key);
            throw $e;
        }
    }

    private function move(Request $request, Ingredient $ingredient, string $token, string $type, callable $difference, ?string $notes): bool
    {
        $key = 'inventory:' . $token;

        if (! Cache::add($key, true, now()->addMinutes(10))) {
            return true; // doble clic: ya se guardó
        }

        try {
            return DB::transaction(function () use ($request, $ingredient, $type, $difference, $notes) {
                $item = Ingredient::lockForUpdate()->findOrFail($ingredient->id);
                $quantity = $difference((float) $item->stock);

                if ($quantity == 0) {
                    return false;
                }

                $item->update(['stock' => round((float) $item->stock + $quantity, 3)]);

                $item->movements()->create([
                    'type' => $type,
                    'quantity' => $quantity,
                    'stock_after' => $item->stock,
                    'unit_cost' => $item->cost,
                    'user_id' => $request->user()->id,
                    'notes' => $notes,
                ]);

                return true;
            });
        } catch (\Throwable $e) {
            Cache::forget($key);
            throw $e;
        }
    }
}