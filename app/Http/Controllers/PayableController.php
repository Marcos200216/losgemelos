<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PayableController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->string('estado')->toString() ?: 'pendientes';
        $search = trim($request->string('q')->toString());
        $today = now()->toDateString();

        $query = Purchase::query()
            ->with([
                'user',
                'items.ingredient' => fn ($q) => $q->withTrashed(),
                'payments' => fn ($q) => $q->orderBy('paid_at')->orderBy('id'),
                'payments.user',
            ])
            ->whereNull('voided_at')
            ->where('payment_type', 'credito');

        if ($search !== '') {
            $query->where(fn ($q) => $q->where('supplier', 'like', "%{$search}%")
                ->orWhereHas('items.ingredient', fn ($i) => $i->withTrashed()->where('name', 'like', "%{$search}%")));
        }

        if ($search !== '') {
            $query->orderByRaw('paid_total >= total')->orderByRaw('due_date is null')->orderBy('due_date');
        } elseif ($filter === 'pagadas') {
            $query->whereColumn('paid_total', '>=', 'total')->orderByDesc('purchased_at');
        } else {
            $query->whereColumn('paid_total', '<', 'total');

            if ($filter === 'vencidas') {
                $query->whereDate('due_date', '<', $today);
            }

            $query->orderByRaw('due_date is null')->orderBy('due_date');
        }

        $pending = Purchase::query()
            ->whereNull('voided_at')
            ->where('payment_type', 'credito')
            ->whereColumn('paid_total', '<', 'total');

        return view('cuentas-por-pagar.index', [
            'purchases' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'filter' => $filter,
            'search' => $search,
            'suppliers' => Purchase::query()->whereNull('voided_at')->where('payment_type', 'credito')
                ->whereNotNull('supplier')->distinct()->orderBy('supplier')->pluck('supplier'),
            'debt' => (clone $pending)->sum(DB::raw('total - paid_total')),
            'overdue' => (clone $pending)->whereDate('due_date', '<', $today)->sum(DB::raw('total - paid_total')),
            'token' => (string) Str::uuid(),
        ]);
    }
}