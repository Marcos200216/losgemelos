<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(private CashService $cash)
    {
    }

    /** Fechas sugeridas según la forma de pago (la semana va de martes a domingo). */
    public function period(string $frequency): array
    {
        $today = now()->startOfDay();
        $first = $today->copy()->startOfMonth();
        $last = $today->copy()->endOfMonth()->startOfDay();
        $tuesday = $today->copy()->startOfWeek(Carbon::TUESDAY);

        return match ($frequency) {
            'month' => [$first, $last],
            'biweek' => $today->day <= 15
                ? [$first, $first->copy()->addDays(14)]
                : [$first->copy()->addDays(15), $last],
            default => [$tuesday, $tuesday->copy()->addDays(5)],
        };
    }

    /** Cuánto toca rebajar de cada vale en el próximo pago. */
    public function dueAdvances(int $employeeId, bool $lock = false): array
    {
        return EmployeeAdvance::where('employee_id', $employeeId)
            ->whereNull('voided_at')
            ->orderBy('id')
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->get()
            ->map(function ($advance) {
                $left = $advance->pending();

                return [
                    'id' => $advance->id,
                    'due' => $advance->installment ? min($advance->installment, $left) : $left,
                ];
            })
            ->filter(fn ($row) => $row['due'] > 0)
            ->values()
            ->all();
    }

    public function pay(array $data, User $user, bool $fromCash): void
    {
        DB::transaction(function () use ($data, $user, $fromCash) {
            // Bloquea al empleado para que no entren dos pagos a la vez
            $employee = Employee::lockForUpdate()->findOrFail($data['employee_id']);

            if (Payroll::where('token', $data['token'])->exists()) {
                return;
            }

            $this->cash->ensureUpToDate();

            $start = Carbon::parse($data['period_start'])->startOfDay();
            $end = Carbon::parse($data['period_end'])->startOfDay();

            $repeated = Payroll::where('employee_id', $employee->id)
                ->whereNull('voided_at')
                ->whereDate('period_start', '<=', $end)
                ->whereDate('period_end', '>=', $start)
                ->first();

            if ($repeated) {
                $this->fail('Ya se le pagó del ' . $repeated->period_start->format('d/m') . ' al ' . $repeated->period_end->format('d/m') . '. Cambia las fechas o anula ese pago.');
            }

            $days = null;
            $base = $employee->amount;

            if ($employee->pay_frequency === 'day') {
                $days = (float) ($data['days'] ?? 0);

                if ($days <= 0 || $days > $start->diffInDays($end) + 1) {
                    $this->fail('Revisa los días trabajados: deben caber entre las dos fechas.');
                }

                $base = round($employee->amount * $days);
            }

            $items = collect($data['items'] ?? []);
            $extras = (float) $items->where('type', 'extra')->sum('amount');
            $deductions = (float) $items->where('type', 'deduction')->sum('amount');
            $available = $base + $extras - $deductions;

            if ($available < 0) {
                $this->fail('Los rebajos son mayores que el pago.');
            }

            $lines = [];
            $advances = 0;

            foreach ($this->dueAdvances($employee->id, true) as $row) {
                $amount = min($row['due'], $available - $advances);

                if ($amount <= 0) {
                    break;
                }

                $lines[] = ['employee_advance_id' => $row['id'], 'amount' => $amount];
                $advances += $amount;
            }

            $total = round($available - $advances, 2);

            if ($total !== round((float) $data['expected_total'], 2)) {
                $this->fail('El total cambió mientras llenabas el pago. Cierra esta ventana, recarga e intenta de nuevo.');
            }

            $sessionId = null;

            if ($data['method'] === 'cash' && $fromCash && $total > 0) {
                $sessionId = $this->cash->lockedOpenId();
                $this->cash->ensureFunds($sessionId, $total, 'pago');
            }

            $payroll = Payroll::create([
                'employee_id' => $employee->id,
                'user_id' => $user->id,
                'pay_frequency' => $employee->pay_frequency,
                'rate' => $employee->amount,
                'period_start' => $start,
                'period_end' => $end,
                'days' => $days,
                'base' => $base,
                'extras' => $extras,
                'deductions' => $deductions,
                'advances' => $advances,
                'total' => $total,
                'method' => $data['method'],
                'cash_session_id' => $sessionId,
                'paid_at' => now(),
                'notes' => $data['notes'] ?? null,
                'token' => $data['token'],
            ]);

            $payroll->items()->createMany($items->values()->all());
            $payroll->advanceLines()->createMany($lines);
        });
    }

    /** Al anular, los vales vuelven a quedar pendientes solos. */
    public function void(Payroll $payroll, string $reason, User $user): void
    {
        DB::transaction(function () use ($payroll, $reason, $user) {
            $row = Payroll::lockForUpdate()->findOrFail($payroll->id);

            if ($row->voided_at) {
                $this->fail('Ese pago ya está anulado.');
            }

            if ($this->cash->isClosed($row->cash_session_id)) {
                $this->fail('La caja de ese pago ya se cerró, no se puede anular.');
            }

            $row->update(['voided_at' => now(), 'voided_by' => $user->id, 'void_reason' => $reason]);
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['pago' => $message]);
    }
}