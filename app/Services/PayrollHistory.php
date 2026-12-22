<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Payroll;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PayrollHistory
{
    public function data(Request $request): array
    {
        $f = $this->filtros($request);

        $payments = Payroll::with(['employee', 'user', 'items'])
            ->whereDate('paid_at', '>=', $f['desde'])
            ->whereDate('paid_at', '<=', $f['hasta'])
            ->when($f['ver'] === 'realizados', fn ($q) => $q->whereNull('voided_at'))
            ->when($f['ver'] === 'anulados', fn ($q) => $q->whereNotNull('voided_at'))
            ->when($f['empleado'], fn ($q) => $q->where('employee_id', $f['empleado']))
            ->orderByDesc('paid_at')
            ->get();

        $advances = \App\Models\EmployeeAdvance::with(['employee', 'user'])
            ->whereDate('given_at', '>=', $f['desde'])
            ->whereDate('given_at', '<=', $f['hasta'])
            ->when($f['ver'] === 'realizados', fn ($q) => $q->whereNull('voided_at'))
            ->when($f['ver'] === 'anulados', fn ($q) => $q->whereNotNull('voided_at'))
            ->when($f['empleado'], fn ($q) => $q->where('employee_id', $f['empleado']))
            ->get();

        $rows = $payments->toBase()
            ->map(fn ($p) => ['type' => 'pago', 'sort' => $p->paid_at->format('Y-m-d H:i:s'), 'item' => $p])
            ->concat($advances->toBase()->map(fn ($a) => ['type' => 'vale', 'sort' => $a->given_at->format('Y-m-d') . ' ' . $a->created_at->format('H:i:s'), 'item' => $a]))
            ->sortByDesc('sort')
            ->values();

        $paid = (float) $payments->whereNull('voided_at')->sum('total');
        $given = (float) $advances->whereNull('voided_at')->sum('amount');
        $totals = ['Pagos' => $paid, 'Vales' => $given, 'Total entregado' => $paid + $given];

        $summary = $rows->filter(fn ($r) => ! $r['item']->voided_at)
            ->groupBy(fn ($r) => $r['item']->employee_id)
            ->map(fn ($g, $id) => [
                'id' => $id,
                'name' => $g->first()['item']->employee->name,
                'total' => (float) $g->sum(fn ($r) => $r['type'] === 'pago' ? $r['item']->total : $r['item']->amount),
            ])
            ->sortBy('name')
            ->values();

        return ['summary' => $summary, 'payments' => $payments, 'rows' => $rows, 'totals' => $totals, 'hf' => $f, 'people' => Employee::orderBy('name')->get()];
    }

    public function tabla(Request $request): array
    {
        $x = $this->data($request);
        $metodos = ['cash' => 'Efectivo', 'sinpe' => 'SINPE', 'transfer' => 'Transferencia'];
        $plata = fn ($n) => '₡' . number_format((float) $n, 0, ',', '.');

        $filas = $x['rows']->map(function ($r) use ($metodos, $plata) {
            $i = $r['item'];
            $pago = $r['type'] === 'pago';
            $detalle = $pago
                ? 'Del ' . $i->period_start->format('d/m') . ' al ' . $i->period_end->format('d/m') . ($i->advances > 0 ? ' (vales rebajados ' . $plata($i->advances) . ')' : '')
                : $i->reason;

            return [
                ($pago ? $i->paid_at : $i->given_at)->format('d/m/Y'),
                $i->employee->name,
                $pago ? 'Pago' : 'Vale',
                $detalle,
                $metodos[$i->method] ?? $i->method,
                $i->user?->name ?? '',
                $i->voided_at ? 'Anulado: ' . $i->void_reason : 'Realizado',
                (float) ($pago ? $i->total : $i->amount),
            ];
        })->all();

        $resumen = [];
        foreach ($x['totals'] as $nombre => $monto) {
            $resumen[] = [$nombre, $monto, 'dinero'];
        }
        foreach ($x['summary'] as $s) {
            $resumen[] = ['Empleado: ' . $s['name'], $s['total'], 'dinero'];
        }

        return [
            'titulo' => 'Planillas',
            'columnas' => [['Fecha', 'texto'], ['Empleado', 'texto'], ['Tipo', 'texto'], ['Detalle', 'texto'], ['Forma de pago', 'texto'], ['Registró', 'texto'], ['Estado', 'texto'], ['Monto', 'dinero']],
            'filas' => $filas,
            'total' => ['Total (sin anulados)', '', '', '', '', '', '', $x['totals']['Total entregado']],
            'resumen' => $resumen,
        ];
    }

    public function filtros(Request $request): array
    {
        $request->validate([
            'periodo'  => 'nullable|in:hoy,semana,mes,rango',
            'mes'      => 'nullable|date_format:Y-m',
            'desde'    => 'nullable|required_if:periodo,rango|date',
            'hasta'    => 'nullable|required_if:periodo,rango|date|after_or_equal:desde',
            'ver'      => 'nullable|in:realizados,anulados,todos',
            'empleado' => 'nullable|integer',
        ], [
            'mes.date_format'      => 'Elige un mes válido.',
            'desde.required_if'    => 'Elige la fecha inicial.',
            'hasta.required_if'    => 'Elige la fecha final.',
            'hasta.after_or_equal' => 'La fecha final no puede ser antes de la inicial.',
        ]);

        $periodo = $request->query('periodo') ?: 'mes';
        $mes = $request->query('mes') ?: today()->format('Y-m');
        $desde = today();
        $hasta = today();

        if ($periodo === 'semana') {
            $desde = today()->startOfWeek(CarbonInterface::TUESDAY);
        } elseif ($periodo === 'mes') {
            $desde = Carbon::parse($mes . '-01');
            $hasta = $desde->copy()->endOfMonth();
        } elseif ($periodo === 'rango') {
            $desde = Carbon::parse($request->query('desde'));
            $hasta = Carbon::parse($request->query('hasta'));
        }

        return [
            'periodo'  => $periodo,
            'mes'      => $mes,
            'desde'    => $desde->toDateString(),
            'hasta'    => $hasta->toDateString(),
            'ver'      => $request->query('ver') ?: 'realizados',
            'empleado' => (int) $request->query('empleado'),
        ];
    }
}