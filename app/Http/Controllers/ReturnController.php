<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\CashService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReturnController extends Controller
{
    public function index(Request $request, CashService $cash)
    {
        $request->validate(['fecha' => 'nullable|date']);

        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $today = now()->startOfDay();
        $day = $request->filled('fecha') ? Carbon::parse($request->query('fecha'))->startOfDay() : $today;
        $session = $cash->current();

        // La cajera solo ve lo de sus propias ventas
        $returns = SaleReturn::with(['sale.client', 'items.saleItem', 'user'])
            ->whereDate('created_at', $day->toDateString())
            ->when(! $isAdmin, fn ($q) => $q->whereHas('sale', fn ($s) => $s->where('user_id', $user->id)))
            ->orderByDesc('id')
            ->get();

        // Ventas de la caja abierta que todavía tienen algo por devolver
        $sales = collect();
        if ($session) {
            $sales = Sale::completed()->with(['items', 'returns.items', 'client'])
                ->where('cash_session_id', $session->id)
                ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
                ->orderByDesc('id')
                ->get()
                ->filter(fn ($s) => $s->items->sum('quantity') > $s->returns->flatMap->items->sum('quantity'))
                ->values();
        }

        return view('devoluciones.index', [
            'returns' => $returns,
            'sales' => $sales,
            'session' => $session,
            'day' => $day,
            'today' => $today,
            'total' => (float) $returns->sum('amount'),
        ]);
    }
}