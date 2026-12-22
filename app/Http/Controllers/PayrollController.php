<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\CashService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Payroll;
use App\Services\PayrollService;


class PayrollController extends Controller
{
           public function index(Request $request, PayrollService $payrolls)
    {
             $filter = in_array($request->query('estado'), ['vales', 'pagos', 'inactivos'], true) ? $request->query('estado') : 'activos';
        $advances = $this->openAdvances();

        return view('planillas.index', [
            'employees'    => Employee::where('is_active', $filter !== 'inactivos')->orderBy('name')->get(),
            'options'      => Employee::where('is_active', true)->orderBy('name')->get(),
            'filter'       => $filter,
            'frequencies'  => Employee::FREQUENCIES,
            'general'      => Setting::get('payroll_frequency', 'week'),
            'activeCount'  => Employee::where('is_active', true)->count(),
            'advances'     => $advances,
                        ...($filter === 'pagos' ? app(\App\Services\PayrollHistory::class)->data($request) : ['payments' => collect()]),
            'pending'      => $advances->groupBy('employee_id')->map(fn ($rows) => (float) $rows->sum('left')),
            'pendingTotal' => (float) $advances->sum('left'),
                        'payData'      => Employee::where('is_active', true)->get()->mapWithKeys(function ($e) use ($payrolls) {
                [$start, $end] = $payrolls->period($e->pay_frequency);

                return [$e->id => [
                    'start' => $start->toDateString(),
                    'end'   => $end->toDateString(),
                    'due'   => array_sum(array_column($payrolls->dueAdvances($e->id), 'due')),
                    'paid'  => Payroll::where('employee_id', $e->id)->whereNull('voided_at')
                        ->whereDate('period_start', '<=', $end)->whereDate('period_end', '>=', $start)->exists(),
                ]];
            }),
        ]);
    }

    public function store(Request $request)
    {
        Employee::create($this->validated($request));

        return back()->with('ok', 'Empleado guardado.');
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->validated($request));

        return back()->with('ok', 'Cambios guardados.');
    }

    public function toggle(Employee $employee)
    {
        $employee->update(['is_active' => ! $employee->is_active]);

        return back()->with('ok', $employee->is_active ? 'Empleado activado.' : 'Empleado desactivado.');
    }

    public function frequency(Request $request)
    {
        $data = $request->validate([
            'payroll_frequency' => ['required', Rule::in(array_keys(Employee::FREQUENCIES))],
        ]);

        Setting::set('payroll_frequency', $data['payroll_frequency']);

        return back()->with('ok', 'Forma de pago general guardada.');
    }

        public function storeAdvance(Request $request, CashService $cash)
    {
        $data = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('is_active', true)],
            'amount'      => ['required', 'integer', 'min:1', 'max:10000000'],
            'installment' => ['nullable', 'integer', 'min:1', 'lte:amount'],
            'reason'      => ['required', 'string', 'max:200'],
            'method'      => ['required', 'in:cash,sinpe,transfer'],
            'token'       => ['required', 'uuid'],
        ], [
            'employee_id.*'   => 'Elige un empleado activo.',
            'amount.required' => 'Escribe el monto del vale.',
            'amount.*'        => 'El monto debe ser un número mayor a cero, sin decimales.',
            'installment.lte' => 'El rebajo por pago no puede ser mayor que el vale.',
            'installment.*'   => 'El rebajo por pago debe ser un número mayor a cero.',
            'reason.required' => 'Escribe el motivo.',
            'reason.max'      => 'El motivo es demasiado largo.',
            'method.*'        => 'Elige la forma de pago.',
        ]);

        DB::transaction(function () use ($request, $cash, $data) {
            if (EmployeeAdvance::where('token', $data['token'])->exists()) {
                return;
            }

            $cash->ensureUpToDate();
            $sessionId = null;

            if ($data['method'] === 'cash' && $request->boolean('from_cash')) {
                $sessionId = $cash->lockedOpenId();
                $cash->ensureFunds($sessionId, (float) $data['amount'], 'amount');
            }

            EmployeeAdvance::create($data + [
                'user_id'         => $request->user()->id,
                'given_at'        => now()->toDateString(),
                'cash_session_id' => $sessionId,
            ]);
        });

        return back()->with('ok', 'Vale guardado.');
    }

    public function voidAdvance(Request $request, EmployeeAdvance $advance, CashService $cash)
    {
        $data = $request->validate(
            ['void_reason' => ['required', 'string', 'max:200']],
            ['void_reason.*' => 'Escribe el motivo de la anulación.']
        );

        DB::transaction(function () use ($request, $cash, $advance, $data) {
            $row = EmployeeAdvance::lockForUpdate()->findOrFail($advance->id);

            $error = match (true) {
                $row->voided_at !== null => 'Ese vale ya está anulado.',
                $row->pending() < $row->amount => 'Ese vale ya se rebajó en un pago. Anula primero el pago.',
                $cash->isClosed($row->cash_session_id) => 'La caja de ese vale ya se cerró, no se puede anular.',
                default => null,
            };

            if ($error) {
                throw ValidationException::withMessages(['void_reason' => $error]);
            }

            $row->update([
                'voided_at'   => now(),
                'voided_by'   => $request->user()->id,
                'void_reason' => $data['void_reason'],
            ]);
        });

        return back()->with('ok', 'Vale anulado.');
    }

        public function pay(Request $request, PayrollService $payrolls)
    {
        $data = $request->validate([
            'employee_id'     => ['required', Rule::exists('employees', 'id')->where('is_active', true)],
            'period_start'    => ['required', 'date'],
            'period_end'      => ['required', 'date', 'after_or_equal:period_start'],
            'days'            => ['nullable', 'numeric', 'min:0.5', 'max:31'],
            'items'           => ['nullable', 'array', 'max:20'],
            'items.*.type'    => ['required', 'in:extra,deduction'],
            'items.*.concept' => ['required', 'string', 'max:150'],
            'items.*.amount'  => ['required', 'integer', 'min:1', 'max:10000000'],
            'method'          => ['required', 'in:cash,sinpe,transfer'],
            'notes'           => ['nullable', 'string', 'max:200'],
            'token'           => ['required', 'uuid'],
            'expected_total'  => ['required', 'numeric', 'min:0'],
        ], [
            'employee_id.*'     => 'Elige un empleado activo.',
            'period_start.*'    => 'Elige la fecha inicial.',
            'period_end.*'      => 'La fecha final no puede ser antes de la inicial.',
            'days.*'            => 'Revisa los días trabajados.',
            'items.*.concept.*' => 'Escribe el motivo de cada extra o rebajo.',
            'items.*.amount.*'  => 'Cada extra o rebajo necesita un monto mayor a cero.',
            'method.*'          => 'Elige la forma de pago.',
        ]);

        $payrolls->pay($data, $request->user(), $request->boolean('from_cash'));

        return back()->with('ok', 'Pago registrado.');
    }

    public function voidPayment(Request $request, Payroll $payroll, PayrollService $payrolls)
    {
        $data = $request->validate(
            ['void_reason' => ['required', 'string', 'max:200']],
            ['void_reason.*' => 'Escribe el motivo de la anulación.']
        );

        $payrolls->void($payroll, $data['void_reason'], $request->user());

        return back()->with('ok', 'Pago anulado.');
    }

    public function export(Request $request, \App\Services\PayrollHistory $history)
    {
        $filtros = $history->filtros($request);
        $desde = \Illuminate\Support\Carbon::parse($filtros['desde']);
        $hasta = \Illuminate\Support\Carbon::parse($filtros['hasta']);
        $libro = app(\App\Services\ReportExcel::class)->crear($history->tabla($request), $desde, $hasta);
        $nombre = 'planillas_' . $desde->format('d-m-Y') . '_' . $hasta->format('d-m-Y') . '.xlsx';

        return response()->streamDownload(function () use ($libro) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save('php://output');
        }, $nombre);
    }

       /** Vales que todavía tienen algo por rebajar. */
    private function openAdvances()
    {
        return EmployeeAdvance::with('employee')
            ->whereNull('voided_at')
            ->withSum(['applications as used' => fn ($q) => $q
                ->whereHas('payroll', fn ($p) => $p->whereNull('voided_at'))], 'amount')
            ->orderByDesc('id')
            ->get()
            ->each(fn ($a) => $a->left = round($a->amount - (float) $a->used, 2))
            ->filter(fn ($a) => $a->left > 0)
            ->values();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'position'      => ['nullable', 'string', 'max:60'],
            'pay_frequency' => ['required', Rule::in(array_keys(Employee::FREQUENCIES))],
            'amount'        => ['required', 'integer', 'min:1', 'max:10000000'],
        ], [
            'name.required'    => 'Escribe el nombre del empleado.',
            'pay_frequency.*'  => 'Elige cómo se le paga.',
            'amount.required'  => 'Escribe cuánto se le paga.',
            'amount.integer'   => 'El monto debe ser un número sin decimales.',
            'amount.min'       => 'El monto debe ser mayor a cero.',
            'amount.max'       => 'El monto es demasiado alto.',
            'max'              => 'El texto es demasiado largo.',
        ]);

        $data['name'] = trim($data['name']);

        return $data;
    }
}