<?php

namespace App\Http\Controllers;

use App\Exceptions\SaleException;
use App\Models\Sale;
use App\Services\SaleReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SaleReturnController extends Controller
{
    public function store(Request $request, Sale $sale, SaleReturnService $service)
    {
        $user = $request->user();
        abort_unless($user->role === 'admin' || (int) $sale->user_id === (int) $user->id, 403);

        $data = $request->validate([
            'token' => 'required|string|max:60',
            'qty' => 'required|array',
            'qty.*' => 'nullable|integer|min:0|max:99',
            'reason' => 'required|string|max:200',
        ], [
            'reason.required' => 'Escribe el motivo de la devolución.',
            'qty.*' => 'Revisa las cantidades a devolver.',
        ]);

        // Evita devolver dos veces con doble clic
        $clave = 'devolucion-' . $data['token'];
        if (! Cache::add($clave, true, 600)) {
            return back()->with('ok', 'Esa devolución ya se había enviado.');
        }

        try {
            $devolucion = $service->create($sale, $user, $data['qty'], $data['reason'], $request->boolean('restock'));
        } catch (SaleException $e) {
            Cache::forget($clave);

            return back()->withErrors(['reason' => $e->getMessage()])->withInput();
        } catch (\Throwable $e) {
            Cache::forget($clave);
            throw $e;
        }

                $id = (int) $devolucion->getKey();

        dispatch(function () use ($id) {
            app(\App\Services\AvisoService::class)->devolucion($id);
        })->afterResponse();

        $efectivo = (float) $devolucion->cash_refund;

        return back()->with('ok', $efectivo > 0
            ? 'Devolución lista. Entrega ₡' . number_format($efectivo, 0, ',', '.') . ' en efectivo.'
            : 'Devolución lista. Se rebajó de la deuda.');
    }
}