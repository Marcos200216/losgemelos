<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\CashService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request, CashService $cash): View
    {
        $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']]);

        $isAdmin = $request->user()->role === 'admin';
        $today = now()->subHours(4)->startOfDay();
        $day = $isAdmin && $request->filled('fecha')
            ? Carbon::parse($request->query('fecha'))->startOfDay()
            : $today->copy();
        $session = $cash->current();

                $query = Sale::with(['items', 'payments', 'user', 'voidedBy', 'cashSession', 'client', 'returns.items'])
            ->orderByDesc('id');

        if ($isAdmin) {
            $from = $day->copy()->addHours(4);
            $query->where('sold_at', '>=', $from)
                ->where('sold_at', '<', $from->copy()->addDay());
        } else {
            // La cajera solo ve las ventas de la caja abierta
            $query->where('cash_session_id', $session?->id ?? 0);
        }

        $sales = $query->get();
        $completed = $sales->where('status', Sale::COMPLETED);

        return view('ventas.index', [
            'sales' => $sales,
            'isAdmin' => $isAdmin,
            'day' => $day,
            'today' => $today,
            'count' => $completed->count(),
                        'total' => (float) $completed->sum('total') - (float) $completed->sum('returned'),
        ]);
    }

    public function ticket(\App\Models\Sale $sale)
    {
        $sale->load(['items', 'payments', 'client', 'user']);

        return view('ventas.ticket', compact('sale'));
    }
}