<?php

namespace App\Services;

use App\Models\CashMovement;
use App\Models\CashSession;
use App\Models\CreditPayment;
use App\Models\Expense;
use App\Models\EmployeeAdvance;
use App\Models\Payroll;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Sale;
use App\Models\SaleReturn;

class CashService
{
    /** La única caja abierta del negocio (o null). */
    public function current(): ?CashSession
    {
        return CashSession::open()->with('user')->orderByDesc('id')->first();
    }

    /** Todo lo que entró y salió de una caja. */
    public function summary(CashSession $session): array
    {
        $payments = Payment::whereHas('sale', function ($q) use ($session) {
            $q->where('cash_session_id', $session->id)->where('status', Sale::COMPLETED);
        })->get();

        $cash = $payments->where('method', Payment::CASH);
        $usdRows = $cash->where('currency', Payment::USD);

        $expenses = (float) Expense::where('cash_session_id', $session->id)
            ->whereNull('voided_at')
            ->sum('amount');

        $purchases = (float) Purchase::where('cash_session_id', $session->id)
            ->where('payment_type', 'contado')
            ->whereNull('voided_at')
            ->sum('total');

        $abonos = (float) PurchasePayment::where('cash_session_id', $session->id)
            ->whereNull('voided_at')
            ->whereHas('purchase', function ($q) {
                $q->where('payment_type', 'credito')->whereNull('voided_at');
            })
            ->sum('amount');

        $cobros = CreditPayment::where('cash_session_id', $session->id)
            ->whereNull('voided_at')
            ->get();

        $movements = CashMovement::where('cash_session_id', $session->id)->get();
        $moved = fn (string $type, string $currency): float => (float) $movements
            ->where('type', $type)
            ->where('currency', $currency)
            ->sum('amount');

                    $advances = (float) EmployeeAdvance::where('cash_session_id', $session->id)
            ->whereNull('voided_at')
            ->sum('amount');

        $payrolls = (float) Payroll::where('cash_session_id', $session->id)
            ->whereNull('voided_at')
            ->sum('total');

        $data = [
            'opening' => (float) $session->opening_amount,
            'sales_cash' => (float) $cash->where('currency', Payment::CRC)->sum('amount'),
            'usd_change' => (float) $usdRows->sum('change_given'),
            'sales_usd' => (float) $usdRows->sum('amount_foreign'),
            'sinpe' => (float) $payments->where('method', Payment::SINPE)->sum('amount'),
            'card' => (float) $payments->where('method', Payment::CARD)->sum('amount'),
            'expenses' => $expenses,
            'purchases' => $purchases,
            'abonos' => $abonos,
                        'advances' => $advances,
            'payrolls' => $payrolls,
            'refunds' => (float) SaleReturn::where('cash_session_id', $session->id)->sum('cash_refund'),
            'cobros_cash' => (float) $cobros->where('method', 'cash')->sum('amount'),
            'cobros_sinpe' => (float) $cobros->where('method', 'sinpe')->sum('amount'),
            'cobros_transfer' => (float) $cobros->where('method', 'transfer')->sum('amount'),
            'in_crc' => $moved('in', 'CRC'),
            'out_crc' => $moved('out', 'CRC'),
            'in_usd' => $moved('in', 'USD'),
            'out_usd' => $moved('out', 'USD'),
        ];

        $data['expected_cash'] = round(
            $data['opening'] + $data['sales_cash'] - $data['usd_change'] + $data['in_crc']
                     - $data['out_crc'] - $expenses - $purchases - $abonos - $advances - $payrolls + $data['cobros_cash'] - $data['refunds'],
            2
        );

        $data['expected_usd'] = round($data['sales_usd'] + $data['in_usd'] - $data['out_usd'], 2);

        return $data;
    }

        /** Caja abierta, bloqueada para que no se cierre mientras se guarda. Usar dentro de una transacción. */
    public function lockedOpenId(string $field = 'from_cash'): int
    {
        $id = CashSession::open()->orderByDesc('id')->lockForUpdate()->value('id');

        if (! $id) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'No hay una caja abierta. Abre la caja o quita "Salió de la caja".',
            ]);
        }

        return (int) $id;
    }

    /** ¿Ese dinero salió de una caja que ya se cerró? */
    public function isClosed(?int $sessionId): bool
    {
        return $sessionId !== null
            && CashSession::lockForUpdate()->find($sessionId)?->status !== 'open';
    }
        /** No deja registrar nada si la caja de un día anterior sigue abierta. */
    public function ensureUpToDate(): void
    {
        $session = $this->current();

        if ($session && $session->isStale()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'caja' => 'La caja del ' . $session->opened_at->format('d/m/Y') . ' sigue abierta. Ciérrala antes de seguir.',
            ]);
        }
    }

    /** No deja sacar de la caja mas de lo que hay. Usar con la caja ya bloqueada. */
    public function ensureFunds(int $sessionId, float $amount, string $field, string $currency = 'CRC'): void
    {
        $summary = $this->summary(CashSession::findOrFail($sessionId));
        $available = $summary[$currency === 'USD' ? 'expected_usd' : 'expected_cash'];

        if (round($amount, 2) > $available) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'No alcanza el dinero de la caja para esto. Revisa el monto.',
            ]);
        }
    }
}
