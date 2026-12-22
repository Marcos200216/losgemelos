<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use App\Services\CashService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('q', ''));
        $categoria = (int) $request->query('categoria', 0);
        $mes = (string) $request->query('mes', '');

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            $mes = now()->format('Y-m');
        }

        $inicio = Carbon::createFromFormat('!Y-m', $mes);
        $fin = $inicio->copy()->endOfMonth();

        $gastos = Expense::with(['category', 'user', 'voider'])
            ->whereBetween('spent_at', [$inicio->toDateString(), $fin->toDateString()])
            ->when($categoria, fn ($query) => $query->where('expense_category_id', $categoria))
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($sub) use ($buscar) {
                    $sub->where('description', 'like', "%{$buscar}%")
                        ->orWhere('note', 'like', "%{$buscar}%");
                });
            })
            ->orderByDesc('spent_at')
            ->orderByDesc('id')
            ->get();

        return view('gastos.index', [
            'gastos' => $gastos,
            'categorias' => ExpenseCategory::orderBy('name')->get(),
            'totalHoy' => Expense::whereNull('voided_at')
                ->whereDate('spent_at', now()->toDateString())
                ->sum('amount'),
            'totalMes' => Expense::whereNull('voided_at')
                ->whereBetween('spent_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('amount'),
            'buscar' => $buscar,
            'categoria' => $categoria,
            'mes' => $mes,
            'token' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'spent_at' => ['required', 'date', 'before_or_equal:today'],
            'expense_category_id' => ['nullable', 'required_without:new_category', 'exists:expense_categories,id'],
            'new_category' => ['nullable', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'method' => ['required', 'in:efectivo,sinpe,transferencia,tarjeta'],
            'from_cash' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
            'token' => ['required', 'string', 'max:64'],
        ], [
            'spent_at.required' => 'Indica la fecha.',
            'spent_at.before_or_equal' => 'La fecha no puede ser futura.',
            'expense_category_id.required_without' => 'Escoge una categoría o escribe una nueva.',
            'expense_category_id.exists' => 'La categoría no existe.',
            'new_category.max' => 'La categoría es muy larga (máximo 60 letras).',
            'description.required' => 'Escribe en qué se gastó.',
            'description.max' => 'La descripción es muy larga.',
            'amount.required' => 'Escribe el monto.',
            'amount.integer' => 'El monto debe ser en colones, sin decimales.',
            'amount.min' => 'El monto debe ser mayor a cero.',
            'amount.max' => 'El monto es demasiado grande.',
            'method.required' => 'Escoge la forma de pago.',
            'method.in' => 'La forma de pago no es válida.',
            'note.max' => 'La nota es muy larga.',
        ]);

        if (Expense::where('token', $datos['token'])->exists()) {
            return redirect()->route('expenses.index')->with('success', 'Gasto registrado.');
        }

               try {
            DB::transaction(function () use ($datos, $request) {
                $deCaja = $datos['method'] === 'efectivo' && $request->boolean('from_cash');
                $cajaId = null;

                if ($deCaja) {
                    $caja = app(CashService::class);
                    $cajaId = $caja->lockedOpenId();
                    $caja->ensureFunds($cajaId, $datos['amount'], 'amount');
                }

                $nueva = Str::squish($datos['new_category'] ?? '');

                $categoriaId = $nueva !== ''
                    ? ExpenseCategory::firstOrCreate(['name' => Str::ucfirst($nueva)])->id
                    : $datos['expense_category_id'];

                Expense::forceCreate([
                    'expense_category_id' => $categoriaId,
                    'user_id' => $request->user()->id,
                    'spent_at' => $datos['spent_at'],
                    'description' => $datos['description'],
                    'amount' => $datos['amount'],
                    'method' => $datos['method'],
                    'from_cash' => $deCaja,
                    'cash_session_id' => $cajaId,
                    'note' => $datos['note'] ?? null,
                    'token' => $datos['token'],
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            if (! Expense::where('token', $datos['token'])->exists()) {
                throw $e;
            }
        }

        return redirect()->route('expenses.index')->with('success', 'Gasto registrado.');
    }

    public function destroy(Expense $expense, CashService $cash)
    {
        return DB::transaction(function () use ($expense, $cash) {
            if ($cash->isClosed($expense->cash_session_id)) {
                return back()->with('error', 'No se puede borrar: ese gasto salió de una caja ya cerrada.');
            }

            $expense->delete();

            return back()->with('success', 'Gasto borrado.');
        });
    }

}