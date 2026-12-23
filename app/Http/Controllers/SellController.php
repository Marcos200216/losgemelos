<?php

namespace App\Http\Controllers;

use App\Exceptions\SaleException;
use App\Models\Category;
use App\Models\Client;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\CashService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

class SellController extends Controller
{
    public function index(Request $request, CashService $cash): View
    {
        $categories = Category::active()
            ->with(['products' => function ($q) {
                $q->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->with(['variants' => fn ($v) => $v->where('is_active', true)->orderBy('sort_order')]);
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

                    $debts = Sale::owing()
            ->selectRaw('client_id, SUM(total - credit_paid) as debt')
            ->groupBy('client_id')
            ->pluck('debt', 'client_id');

        $clients = Client::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Client $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'debt' => (float) ($debts[$c->id] ?? 0),
            ]);

        return view('vender.index', [
            'categories' => $categories,
                        'clients' => $clients,
            'session' => $cash->current(),
            'rate' => (float) Setting::get('exchange_rate_buy', 0),
            'canDiscount' => $request->user()->canGiveDiscount(),
        ]);
    }

    public function store(Request $request, SaleService $sales): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:60'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'payments' => ['present', 'array'],
            'payments.*.method' => ['required', 'in:cash,sinpe,card'],
            'payments.*.currency' => ['required', 'in:CRC,USD'],
            'payments.*.amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'payments.*.reference' => ['nullable', 'string', 'max:60'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:200'],
            'customer_name' => ['nullable', 'string', 'max:100'],
                        'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'items.required' => 'Agrega al menos un producto a la cuenta.',
            'items.*.quantity.*' => 'Revisa las cantidades de la cuenta.',
            'payments.*.amount.*' => 'Revisa los montos del pago.',
            'discount.*' => 'El descuento debe ser en colones, sin decimales.',
            'discount_reason.max' => 'El motivo del descuento es muy largo.',
            'customer_name.max' => 'El nombre del cliente es muy largo.',
            'notes.max' => 'La nota es muy larga.',
        ]);

        $key = 'once:sale:' . $data['token'];

        if (! Cache::add($key, 'pendiente', now()->addDay())) {
            $previous = Cache::get($key);

            return is_array($previous)
                ? response()->json($previous)
                : response()->json(['message' => 'La venta se está registrando. Espera un momento.'], 409);
        }

        try {
            $sale = $sales->create($request->user(), $data);
                        $ventaId = (int) $sale->getKey();

            dispatch(function () use ($ventaId) {
                app(\App\Services\AvisoService::class)->insumosAlMinimo($ventaId);
            })->afterResponse();
        } catch (SaleException $e) {
            Cache::forget($key);

            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Cache::forget($key);
            throw $e;
        }

        $result = [
            'id' => $sale->id,
            'number' => $sale->number,
            'total' => (float) $sale->total,
            'change' => (float) $sale->payments()->sum('change_given'),
        ];

        Cache::put($key, $result, now()->addDay());

        return response()->json($result);
    }

    public function void(Request $request, Sale $sale, SaleService $sales): JsonResponse
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:200']],
            ['reason.required' => 'Escribe el motivo de la anulación.']
        );

        $user = $request->user();
        abort_unless($user->role === 'admin' || $sale->user_id === $user->id, 403);

        try {
            $sales->void($sale, $user, $data['reason']);
        } catch (SaleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

                $id = (int) $sale->getKey();

        dispatch(function () use ($id) {
            app(\App\Services\AvisoService::class)->ventaAnulada($id);
        })->afterResponse();

        return response()->json(['message' => 'Venta anulada.']);
    }
}