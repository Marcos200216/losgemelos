<?php

namespace App\Services;

use App\Http\Controllers\ReportController;
use App\Models\Sale;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    // Tipos de columna: texto, dinero, numero, usd, pct
    public function armar(string $reporte, CarbonInterface $desde, CarbonInterface $hasta, array $x): array
    {
        $d = $desde->toDateString();
        $h = $hasta->toDateString();
        $entre = fn ($q, string $c) => $q->whereDate($c, '>=', $d)->whereDate($c, '<=', $h);
        $fecha = fn ($f, string $formato = 'd/m/Y') => $f ? Carbon::parse($f)->format($formato) : '';
        $pct = fn ($parte, $todo) => $todo > 0 ? $parte * 100 / $todo : 0;
        $nombres = ['cash' => 'Efectivo', 'sinpe' => 'SINPE', 'card' => 'Tarjeta'];
        $ventas = $entre(DB::table('sales')->where('status', Sale::COMPLETED), 'sold_at');
        $numVentas = (clone $ventas)->count();

        if ($reporte === 'planillas') {
            return app(PayrollHistory::class)->tabla(new \Illuminate\Http\Request([
                'periodo' => 'rango', 'desde' => $d, 'hasta' => $h, 'ver' => 'realizados',
            ]));
        }

        switch ($reporte) {
            case 'balance':
                $cuantos = fn ($tabla, $campo) => $entre(DB::table($tabla)->whereNull('voided_at'), $campo)->count();
                $columnas = [['Tipo', 'texto'], ['Concepto', 'texto'], ['Registros', 'numero'], ['Monto', 'dinero']];
                $filas = [
                    ['Entrada', 'Ventas cobradas al vender', $numVentas - (clone $ventas)->where('is_credit', true)->count(), $x['contado']],
                    ['Entrada', 'Abonos de clientes', $cuantos('credit_payments', 'paid_at'), $x['abonos']],
                    ['Entrada', 'Devuelto en efectivo', $entre(DB::table('sale_returns')->where('cash_refund', '>', 0), 'created_at')->count(), -$x['devuelto']],
                    ['Salida', 'Compras de contado', $entre(DB::table('purchases')->whereNull('voided_at')->where('payment_type', 'contado'), 'purchased_at')->count(), -$x['comprasContado']],
                    ['Salida', 'Abonos a proveedores', $cuantos('purchase_payments', 'paid_at'), -$x['abonosCompras']],
                    ['Salida', 'Gastos', $cuantos('expenses', 'spent_at'), -$x['gastado']],
                    ['Salida', 'Vales a empleados', $cuantos('employee_advances', 'given_at'), -$x['vales']],
                    ['Salida', 'Pagos de planilla', $cuantos('payrolls', 'paid_at'), -$x['planilla']],
                ];
                $resumen = [['Entró', $x['entro'], 'dinero'], ['Salió', $x['salio'], 'dinero'], ['Quedó', $x['entro'] - $x['salio'], 'dinero']];
                $total = ['Balance', '', null, $x['entro'] - $x['salio']];
                break;

            case 'ventas':
                $columnas = [['Producto', 'texto'], ['Presentación', 'texto'], ['Cantidad', 'numero'], ['Precio prom.', 'dinero'], ['Monto', 'dinero'], ['Parte del total', 'pct']];
                $filas = $x['productos']->map(fn ($p) => [$p->product_name, $p->variant_name, (float) $p->cantidad, $p->monto / $p->cantidad, (float) $p->monto, $pct($p->monto, $x['vendido'])])->all();
                $resumen = [
                    ['Vendido', $x['vendido'], 'dinero'],
                    ['Ventas', $numVentas, 'numero'],
                    ['Promedio por venta', $numVentas ? $x['vendido'] / $numVentas : 0, 'dinero'],
                    ['Descuentos', (clone $ventas)->sum('discount'), 'dinero'],
                    ['Devoluciones', (clone $ventas)->sum('returned'), 'dinero'],
                ];
                $total = ['Total', '', $x['productos']->sum('cantidad'), null, $x['vendido'], null];
                break;

            case 'pagos':
                $conteo = $entre(DB::table('payments as p')->join('sales as s', 's.id', '=', 'p.sale_id')->where('s.status', Sale::COMPLETED), 's.sold_at')
                    ->selectRaw("CONCAT(p.method, '-', p.currency) as clave, COUNT(*) as n")->groupBy('clave')->pluck('n', 'clave');
                $todo = $x['contado'] + $x['aCredito'];
                $columnas = [['Forma de pago', 'texto'], ['Cobros', 'numero'], ['Dólares', 'usd'], ['Monto', 'dinero'], ['%', 'pct']];
                $filas = $x['pagos']->map(fn ($p) => [
                    $p->currency === 'USD' ? 'Dólares' : ($nombres[$p->method] ?? $p->method),
                    $conteo[$p->method . '-' . $p->currency] ?? 0,
                    $p->currency === 'USD' ? (float) $p->extranjero : null,
                    (float) $p->monto,
                    $pct($p->monto, $todo),
                ])->all();
                $filas[] = ['Crédito', (clone $ventas)->where('is_credit', true)->count(), null, $x['aCredito'], $pct($x['aCredito'], $todo)];
                $resumen = [['Cobrado al vender', $x['contado'], 'dinero'], ['A crédito', $x['aCredito'], 'dinero'], ['Abonos recibidos', $x['abonos'], 'dinero'], ['Devuelto', $x['devuelto'], 'dinero']];
                $total = ['Total', null, null, $todo, null];
                break;

            case 'compras':
                $lista = $entre(DB::table('purchases as c')->leftJoin('users as u', 'u.id', '=', 'c.user_id')->whereNull('c.voided_at'), 'c.purchased_at')
                    ->select('c.*', 'u.name as usuario')->orderByDesc('c.purchased_at')->get();
                $detalle = DB::table('purchase_items as i')->join('ingredients as g', 'g.id', '=', 'i.ingredient_id')
                    ->whereIn('i.purchase_id', $lista->pluck('id'))
                    ->select('i.purchase_id', 'i.quantity', 'g.name', 'g.unit')->get()->groupBy('purchase_id');
                $saldo = fn ($c) => $c->payment_type === 'credito' ? (float) $c->total - (float) $c->paid_total : 0;
                $columnas = [['Fecha', 'texto'], ['Proveedor', 'texto'], ['Insumos', 'texto'], ['Tipo', 'texto'], ['Vence', 'texto'], ['Registró', 'texto'], ['Total', 'dinero'], ['Saldo', 'dinero']];
                $filas = $lista->map(fn ($c) => [
                    $fecha($c->purchased_at),
                    $c->supplier ?: 'Sin proveedor',
                    ($detalle[$c->id] ?? collect())->map(fn ($i) => $i->name . ' (' . (float) $i->quantity . ' ' . $i->unit . ')')->implode(', '),
                    $c->payment_type === 'credito' ? 'Crédito' : 'Contado',
                    $fecha($c->due_date),
                    $c->usuario ?? '',
                    (float) $c->total,
                    $saldo($c),
                ])->all();
                $resumen = [['Comprado', $x['comprado'], 'dinero'], ['Compras', $lista->count(), 'numero'], ['Por pagar', $lista->sum($saldo), 'dinero']];
                $total = ['Total', '', '', '', '', '', $x['comprado'], $lista->sum($saldo)];
                break;

            case 'gastos':
                $lista = $entre(DB::table('expenses as g')
                    ->leftJoin('expense_categories as c', 'c.id', '=', 'g.expense_category_id')
                    ->leftJoin('users as u', 'u.id', '=', 'g.user_id')
                    ->whereNull('g.voided_at'), 'g.spent_at')
                    ->select('g.*', 'c.name as categoria', 'u.name as usuario')->orderByDesc('g.spent_at')->get();
                $columnas = [['Fecha', 'texto'], ['Categoría', 'texto'], ['Detalle', 'texto'], ['Pago', 'texto'], ['De caja', 'texto'], ['Registró', 'texto'], ['Nota', 'texto'], ['Monto', 'dinero']];
                $filas = $lista->map(fn ($g) => [$fecha($g->spent_at), $g->categoria ?? '', $g->description ?? '', ucfirst($g->method), $g->from_cash ? 'Sí' : 'No', $g->usuario ?? '', $g->note ?? '', (float) $g->amount])->all();
                $resumen = [['Gastado', $x['gastado'], 'dinero'], ['Gastos', $lista->count(), 'numero'], ['Pagado de caja', $lista->where('from_cash', 1)->sum('amount'), 'dinero']];
                $total = ['Total', '', '', '', '', '', '', $x['gastado']];
                break;

            case 'insumos':
                $stock = DB::table('ingredients')->whereNull('deleted_at')->get()->keyBy('name');
                $bajo = fn ($g) => $g && $g->stock <= $g->min_stock;
                $columnas = [['Insumo', 'texto'], ['Unidad', 'texto'], ['Usado', 'numero'], ['Merma', 'numero'], ['Costo merma', 'dinero'], ['Existencia hoy', 'numero'], ['Mínimo', 'numero'], ['Estado', 'texto']];
                $filas = $x['insumos']->map(function ($i) use ($stock, $bajo) {
                    $g = $stock[$i->name] ?? null;

                    return [$i->name, $i->unit, (float) $i->usado, (float) $i->merma, (float) $i->costo_merma, $g?->stock, $g?->min_stock, $bajo($g) ? 'Bajo' : 'Bien'];
                })->all();
                $resumen = [['Insumos con movimiento', $x['insumos']->count(), 'numero'], ['Costo de merma', $x['insumos']->sum('costo_merma'), 'dinero'], ['En mínimo hoy', $stock->filter($bajo)->count(), 'numero']];
                $total = ['Total', '', null, null, $x['insumos']->sum('costo_merma'), null, null, ''];
                break;

            default:
                $lista = $entre(DB::table('cash_sessions as c')
                    ->leftJoin('users as a', 'a.id', '=', 'c.user_id')
                    ->leftJoin('users as z', 'z.id', '=', 'c.closed_by')
                    ->where('c.status', 'closed'), 'c.closed_at')
                    ->select('c.*', 'a.name as abrio', 'z.name as cerro')->orderByDesc('c.closed_at')->get();
                $ids = $lista->pluck('id');
                $vend = DB::table('sales')->where('status', Sale::COMPLETED)->whereIn('cash_session_id', $ids)
                    ->selectRaw('cash_session_id as id, COUNT(*) as n, SUM(total - returned) as monto')->groupBy('cash_session_id')->get()->keyBy('id');
                $cobros = DB::table('payments as p')->join('sales as s', 's.id', '=', 'p.sale_id')
                    ->where('s.status', Sale::COMPLETED)->whereIn('s.cash_session_id', $ids)
                    ->select('s.cash_session_id', 'p.method', 'p.currency', 'p.amount')->get()->groupBy('cash_session_id');
                $movs = DB::table('cash_movements')->whereIn('cash_session_id', $ids)->where('currency', 'CRC')->get()->groupBy('cash_session_id');
                $devs = DB::table('sale_returns')->whereIn('cash_session_id', $ids)->get()->groupBy('cash_session_id');
                $cobrado = fn ($id, $metodo) => ($cobros[$id] ?? collect())->where('method', $metodo)->where('currency', 'CRC')->sum('amount');
                $mov = fn ($id, $tipo) => ($movs[$id] ?? collect())->where('type', $tipo)->sum('amount');

                $columnas = [['Cierre', 'texto'], ['Abrió', 'texto'], ['Cerró', 'texto'], ['Diferencia', 'dinero'], ['Esperado', 'dinero'], ['Contado', 'dinero'], ['Fondo inicial', 'dinero'], ['Ventas', 'numero'], ['Vendido', 'dinero'], ['Efectivo', 'dinero'], ['SINPE', 'dinero'], ['Tarjeta', 'dinero'], ['Entradas', 'dinero'], ['Salidas', 'dinero'], ['Devoluciones', 'dinero'], ['US$ esperado', 'usd'], ['US$ contado', 'usd'], ['Nota', 'texto']];
                $filas = $lista->map(fn ($c) => [
                    $fecha($c->closed_at, 'd/m/Y g:i a'), $c->abrio ?? '', $c->cerro ?? '',
                    $c->counted_cash - $c->expected_cash, $c->expected_cash, $c->counted_cash, $c->opening_amount,
                    $vend[$c->id]->n ?? 0, $vend[$c->id]->monto ?? 0,
                    $cobrado($c->id, 'cash'), $cobrado($c->id, 'sinpe'), $cobrado($c->id, 'card'),
                    $mov($c->id, 'in'), $mov($c->id, 'out'), ($devs[$c->id] ?? collect())->sum('cash_refund'),
                    $c->expected_usd, $c->counted_usd, $c->notes ?? '',
                ])->all();
                $difs = $lista->map(fn ($c) => $c->counted_cash - $c->expected_cash);
                $resumen = [
                    ['Cierres', $lista->count(), 'numero'],
                    ['Sobrantes', $difs->filter(fn ($n) => $n > 0)->sum(), 'dinero'],
                    ['Faltantes', $difs->filter(fn ($n) => $n < 0)->sum(), 'dinero'],
                    ['Vendido', $vend->sum('monto'), 'dinero'],
                ];
                $total = null;
        }

        return ['titulo' => ReportController::REPORTES[$reporte][0], 'columnas' => $columnas, 'filas' => $filas, 'total' => $total, 'resumen' => $resumen];
    }
}