<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use App\Services\CashService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->string('estado')->toString() ?: 'todas';
        $search = trim($request->string('q')->toString());

        $query = Purchase::with([
            'user',
            'items.ingredient' => fn ($q) => $q->withTrashed(),
            'payments' => fn ($q) => $q->orderBy('paid_at')->orderBy('id'),
            'payments.user',
        ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('supplier', 'like', "%{$search}%")
                    ->orWhereHas('items.ingredient', fn ($i) => $i->withTrashed()->where('name', 'like', "%{$search}%"));
            });
        }

        match ($filter) {
            'pendientes' => $query->whereNull('voided_at')->where('payment_type', 'credito')->whereColumn('paid_total', '<', 'total'),
            'canceladas' => $query->whereNull('voided_at')->where('payment_type', 'credito')->whereColumn('paid_total', '>=', 'total'),
            'anuladas' => $query->whereNotNull('voided_at'),
            default => null,
        };

        return view('compras.index', [
            'purchases' => $query->orderByDesc('purchased_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'ingredients' => Ingredient::active()->orderBy('name')->get(),
            'filter' => $filter,
            'search' => $search,
            'monthTotal' => Purchase::whereNull('voided_at')
                ->whereBetween('purchased_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total'),
            'debt' => Purchase::whereNull('voided_at')->where('payment_type', 'credito')
                ->sum(DB::raw('total - paid_total')),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'purchased_at' => ['required', 'date', 'before_or_equal:today'],
            'payment_type' => ['required', Rule::in(['contado', 'credito'])],
            'supplier' => ['nullable', 'required_if:payment_type,credito', 'string', 'max:120'],
            'due_date' => ['nullable', 'date', 'after_or_equal:purchased_at'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => ['required', 'distinct', Rule::exists('ingredients', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:100000'],
            'items.*.total' => ['required', 'integer', 'min:1', 'max:100000000'],
        ], [
            'purchased_at.before_or_equal' => 'La fecha no puede ser futura.',
            'supplier.required_if' => 'En una compra a crédito, escriba el proveedor.',
            'due_date.after_or_equal' => 'La fecha límite no puede ser antes de la compra.',
            'items.required' => 'Agregue al menos un ingrediente.',
            'items.*.ingredient_id.required' => 'Elija el ingrediente.',
            'items.*.ingredient_id.distinct' => 'Hay un ingrediente repetido.',
            'items.*.quantity.*' => 'Escriba una cantidad válida.',
            'items.*.total.*' => 'Escriba el total pagado en colones, sin decimales.',
        ]);

        return $this->once($data['token'], 'Compra registrada.', function () use ($data, $request) {
            $date = Carbon::parse($data['purchased_at'])->setTimeFrom(now());
            $credit = $data['payment_type'] === 'credito';

                        $total = collect($data['items'])->sum('total');
            $cajaId = null;

            if (! $credit && $request->boolean('from_cash')) {
                $caja = app(CashService::class);
                $cajaId = $caja->lockedOpenId();
                $caja->ensureFunds($cajaId, $total, 'from_cash');
            }

            $purchase = Purchase::forceCreate([
                'cash_session_id' => $cajaId,
                'user_id' => $request->user()->id,
                'supplier' => $data['supplier'] ?? null,
                'purchased_at' => $date,
                'payment_type' => $data['payment_type'],
                'due_date' => $credit ? ($data['due_date'] ?? null) : null,
                'notes' => $data['notes'] ?? null,
                'total' => collect($data['items'])->sum('total'),
            ]);

            foreach ($data['items'] as $line) {
                $ingredient = Ingredient::lockForUpdate()->findOrFail($line['ingredient_id']);

                // Kilos y litros se guardan en gramos y mililitros
                $factor = in_array($ingredient->unit, ['g', 'ml']) ? 1000 : 1;
                $quantity = round($line['quantity'] * $factor, 3);
                $unitCost = round($line['total'] / $quantity, 4);

                $purchase->items()->create([
                    'ingredient_id' => $ingredient->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'subtotal' => $line['total'],
                ]);

                // Una compra con fecha vieja no cambia el costo más reciente
                $hasNewer = Purchase::whereNull('voided_at')
                    ->where('purchased_at', '>', $date)
                    ->whereHas('items', fn ($q) => $q->where('ingredient_id', $ingredient->id))
                    ->exists();

                $ingredient->stock = (float) $ingredient->stock + $quantity;

                if (! $hasNewer) {
                    $ingredient->cost = $unitCost;
                }

                $ingredient->save();

                $this->move($ingredient, StockMovement::PURCHASE, $quantity, $unitCost, $purchase, $request);
            }
        });
    }

    public function pay(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::in(['efectivo', 'sinpe', 'transferencia'])],
            'reference' => ['nullable', 'string', 'max:60'],
        ], [
            'amount.*' => 'Escriba el monto en colones, sin decimales.',
        ]);

        return $this->once($data['token'], 'Abono registrado.', function () use ($data, $request, $purchase) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);
            $balance = (float) $purchase->total - (float) $purchase->paid_total;

            if ($purchase->voided_at || $purchase->payment_type !== 'credito') {
                throw ValidationException::withMessages(['amount' => 'Esta compra no admite abonos.']);
            }

            if ($data['amount'] > $balance) {
                throw ValidationException::withMessages(['amount' => 'El abono es mayor que el saldo.']);
            }

                        $cajaId = null;

            if ($data['method'] === 'efectivo' && $request->boolean('from_cash')) {
                $caja = app(CashService::class);
                $cajaId = $caja->lockedOpenId('amount');
                $caja->ensureFunds($cajaId, $data['amount'], 'amount');
            }

            $purchase->payments()->forceCreate([
                'cash_session_id' => $cajaId,
                'user_id' => $request->user()->id,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => now(),
            ]);

            $purchase->update(['paid_total' => (float) $purchase->paid_total + $data['amount']]);
        });
    }

    public function voidPayment(Request $request, PurchasePayment $payment)
    {
        $data = $this->reason($request);

        DB::transaction(function () use ($data, $request, $payment) {
            $purchase = Purchase::lockForUpdate()->findOrFail($payment->purchase_id);
            $payment = PurchasePayment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at) {
                throw ValidationException::withMessages(['void_reason' => 'Este abono ya estaba anulado.']);
            }

                        if (app(CashService::class)->isClosed($payment->cash_session_id)) {
                throw ValidationException::withMessages(['void_reason' => 'No se puede anular: ese abono salió de una caja ya cerrada.']);
            }

            $payment->update([
                'voided_at' => now(),
                'voided_by' => $request->user()->id,
                'void_reason' => $data['void_reason'],
            ]);

            $purchase->update(['paid_total' => (float) $purchase->paid_total - (float) $payment->amount]);
        });

        return back()->with('ok', 'Abono anulado.');
    }

    public function void(Request $request, Purchase $purchase)
    {
        $data = $this->reason($request);

        DB::transaction(function () use ($data, $request, $purchase) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->voided_at) {
                throw ValidationException::withMessages(['void_reason' => 'Esta compra ya estaba anulada.']);
            }

            if ((float) $purchase->paid_total > 0) {
                throw ValidationException::withMessages(['void_reason' => 'Esta compra tiene abonos. Anúlelos primero.']);
            }

                        if (app(CashService::class)->isClosed($purchase->cash_session_id)) {
                throw ValidationException::withMessages(['void_reason' => 'No se puede anular: esa compra salió de una caja ya cerrada.']);
            }

            $purchase->update([
                'voided_at' => now(),
                'voided_by' => $request->user()->id,
                'void_reason' => $data['void_reason'],
            ]);

            foreach ($purchase->items as $item) {
                $ingredient = Ingredient::withTrashed()->lockForUpdate()->findOrFail($item->ingredient_id);
                $quantity = (float) $item->quantity;

                if ((float) $ingredient->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'void_reason' => "No se puede anular: ya se usó parte de {$ingredient->name}. Haga un ajuste en Ingredientes.",
                    ]);
                }

                $ingredient->stock = (float) $ingredient->stock - $quantity;

                // Si el costo venía de esta compra, vuelve al de la compra anterior
                if (round((float) $ingredient->cost, 4) === round((float) $item->unit_cost, 4)) {
                    $previous = Purchase::whereNull('voided_at')
                        ->whereHas('items', fn ($q) => $q->where('ingredient_id', $ingredient->id))
                        ->orderByDesc('purchased_at')->orderByDesc('id')
                        ->first();

                    if ($previous) {
                        $ingredient->cost = $previous->items()->where('ingredient_id', $ingredient->id)->value('unit_cost');
                    }
                }

                $ingredient->save();

                $this->move($ingredient, StockMovement::VOID, -$quantity, $item->unit_cost, $purchase, $request);
            }
        });

        return back()->with('ok', 'Compra anulada.');
    }

    // Evita que un doble clic guarde dos veces
    private function once(string $token, string $message, callable $action)
    {
        $key = 'compra-token:' . $token;

        if (! Cache::add($key, true, now()->addDay())) {
            return back()->with('ok', 'Eso ya se había enviado.');
        }

        try {
            DB::transaction($action);
        } catch (Throwable $e) {
            Cache::forget($key);
            throw $e;
        }

        return back()->with('ok', $message);
    }

    private function reason(Request $request): array
    {
        return $request->validate(
            ['void_reason' => ['required', 'string', 'max:255']],
            ['void_reason.required' => 'Escriba el motivo de la anulación.']
        );
    }

    private function move(Ingredient $ingredient, string $type, float $quantity, $unitCost, Purchase $purchase, Request $request): void
    {
        StockMovement::create([
            'ingredient_id' => $ingredient->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $ingredient->stock,
            'unit_cost' => $unitCost,
            'user_id' => $request->user()->id,
            'reference_type' => $purchase->getMorphClass(),
            'reference_id' => $purchase->id,
        ]);
    }
}