<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\Client;
use App\Models\CreditPayment;
use App\Models\Sale;
use App\Services\CashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReceivableController extends Controller
{
    public function index(CashService $cash)
    {
        $session = $cash->current();
        $sales = Sale::owing()->orderBy('created_at')->get()->groupBy('client_id');

        // Todos los que han tenido credito, para verlos en "Pagados"
        $recientes = Sale::where('is_credit', true)->where('status', Sale::COMPLETED)->pluck('client_id');

        $ids = $sales->keys()->merge($recientes)->unique();

        $payments = CreditPayment::with('user')->whereIn('client_id', $ids)
            ->orderByDesc('id')->get()->groupBy('client_id');

        $clients = Client::whereIn('id', $ids)->orderBy('name')->get()
            ->map(function ($c) use ($sales, $payments) {
                $pendientes = $sales->get($c->id, collect());

                return [
                    'client' => $c,
                    'sales' => $pendientes,
                    'debt' => (float) $pendientes->sum(fn ($s) => $s->balance()),
                    'payments' => $payments->get($c->id, collect())->groupBy('batch')->take(15),
                ];
            })
            ->sortByDesc('debt')->values();

        return view('cuentas-por-cobrar.index', [
            'clients' => $clients,
            'total' => $clients->sum('debt'),
            'session' => $session,
        ]);
    }

    public function store(Request $request, CashService $cash)
    {
        $data = $request->validate([
            'token' => 'required|string|max:60',
            'client_id' => 'required|exists:clients,id',
            'method' => 'required|in:cash,sinpe,transfer',
            'amount' => 'required|integer|min:1',
            'reference' => 'nullable|string|max:100',
        ], [
            'method.*' => 'Elige la forma de pago.',
            'amount.*' => 'Escribe un monto válido, sin decimales.',
        ]);

        // Evita guardar dos veces con doble clic
        $clave = 'abono-' . $data['token'];
        if (! Cache::add($clave, true, 600)) {
            return back()->with('ok', 'Ese abono ya se había enviado.');
        }

        try {
            DB::transaction(function () use ($data, $request, $cash) {
                $cash->ensureUpToDate();

                $sessionId = CashSession::open()->orderByDesc('id')->lockForUpdate()->value('id');
                if (! $sessionId) {
                    throw ValidationException::withMessages(['caja' => 'Abre la caja antes de recibir abonos.']);
                }

                $ventas = Sale::owing()->where('client_id', $data['client_id'])
                    ->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();

                $resto = (float) $data['amount'];
                if ($resto > round($ventas->sum(fn ($s) => $s->balance()), 2)) {
                    throw ValidationException::withMessages(['amount' => 'El abono es mayor que la deuda.']);
                }

                // Primero se paga la venta más vieja
                $batch = (string) Str::uuid();
                foreach ($ventas as $venta) {
                    if ($resto <= 0) break;
                    $parte = min($resto, (float) $venta->balance());

                    CreditPayment::forceCreate([
                        'batch' => $batch,
                        'client_id' => $data['client_id'],
                        'sale_id' => $venta->id,
                        'user_id' => $request->user()->id,
                        'cash_session_id' => $sessionId,
                        'method' => $data['method'],
                        'amount' => $parte,
                        'reference' => $data['reference'] ?? null,
                        'paid_at' => now(),
                    ]);

                    $venta->forceFill(['credit_paid' => $venta->credit_paid + $parte])->save();
                    $resto = round($resto - $parte, 2);
                }
            });
        } catch (\Throwable $e) {
            Cache::forget($clave);
            throw $e;
        }

        return back()->with('ok', 'Abono registrado.');
    }

    public function void(Request $request, CashService $cash, string $batch)
    {
        $data = $request->validate(
            ['reason' => 'required|string|max:200'],
            ['reason.required' => 'Escribe el motivo.']
        );

        DB::transaction(function () use ($data, $request, $cash, $batch) {
            $abonos = CreditPayment::where('batch', $batch)->whereNull('voided_at')->lockForUpdate()->get();

            if ($abonos->isEmpty()) {
                throw ValidationException::withMessages(['reason' => 'Ese abono ya estaba anulado.']);
            }

            $primero = $abonos->first();

            if ($cash->isClosed($primero->cash_session_id)) {
                throw ValidationException::withMessages(['reason' => 'La caja de ese abono ya se cerró.']);
            }

            if ($primero->method === 'cash') {
                $cash->ensureFunds($primero->cash_session_id, (float) $abonos->sum('amount'), 'reason');
            }

            foreach ($abonos as $abono) {
                $venta = Sale::lockForUpdate()->findOrFail($abono->sale_id);
                if ($venta->returns()->where('cash_refund', '>', 0)->exists()) {
                    throw ValidationException::withMessages(['reason' => 'De esta venta ya se devolvió dinero: el abono no se puede anular.']);
                }
                $venta->forceFill(['credit_paid' => max(0, $venta->credit_paid - $abono->amount)])->save();

                $abono->forceFill([
                    'voided_at' => now(),
                    'voided_by' => $request->user()->id,
                    'void_reason' => $data['reason'],
                ])->save();
            }
        });

        return back()->with('ok', 'Abono anulado.');
    }
}