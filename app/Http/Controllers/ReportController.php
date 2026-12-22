<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public const REPORTES = [
        'balance'  => ['Balance', 'Lo que entró, salió y quedó'],
        'ventas'   => ['Ventas', 'Productos vendidos'],
        'pagos'    => ['Formas de pago', 'Cómo pagaron los clientes'],
        'compras'  => ['Compras', 'Compras a proveedores'],
        'gastos'   => ['Gastos', 'Gastos del negocio'],
        'insumos'  => ['Insumos y merma', 'Lo que se gastó y se perdió'],
        'cierres'  => ['Cierres de caja', 'Sobrantes y faltantes'],
        'planillas' => ['Planillas', 'Pagos y vales a empleados'],
    ];

    public function index()
    {
        return view('reportes.index', ['reportes' => self::REPORTES]);
    }

    public function show(Request $request, string $reporte)
    {
        [$periodo, $desde, $hasta] = $this->periodo($request);
                $tabla = app(\App\Services\ReportService::class)->armar($reporte, $desde, $hasta, $this->datos($desde, $hasta));

        return view('reportes.ver', compact('reporte', 'periodo', 'desde', 'hasta', 'tabla'));
    }

        public function export(Request $request, string $reporte)
    {
        [, $desde, $hasta] = $this->periodo($request);
        $tabla = app(\App\Services\ReportService::class)->armar($reporte, $desde, $hasta, $this->datos($desde, $hasta));
        $libro = app(\App\Services\ReportExcel::class)->crear($tabla, $desde, $hasta);
        $nombre = \Illuminate\Support\Str::slug($tabla['titulo']) . '_' . $desde->format('d-m-Y') . '_' . $hasta->format('d-m-Y') . '.xlsx';

        return response()->streamDownload(function () use ($libro) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save('php://output');
        }, $nombre);
    }

    protected function periodo(Request $request): array
    {
        $request->validate([
            'periodo' => 'nullable|in:hoy,semana,mes,rango',
            'desde'   => 'nullable|required_if:periodo,rango|date',
            'hasta'   => 'nullable|required_if:periodo,rango|date|after_or_equal:desde',
        ], [
            'desde.required_if'    => 'Elige la fecha inicial.',
            'hasta.required_if'    => 'Elige la fecha final.',
            'hasta.after_or_equal' => 'La fecha final no puede ser antes de la inicial.',
        ]);

        $periodo = $request->query('periodo', 'hoy');
        $desde = today();
        $hasta = today();

        if ($periodo === 'semana') {
            $desde = today()->startOfWeek(CarbonInterface::TUESDAY);
        } elseif ($periodo === 'mes') {
            $desde = today()->startOfMonth();
        } elseif ($periodo === 'rango') {
            $desde = Carbon::parse($request->query('desde'));
            $hasta = Carbon::parse($request->query('hasta'));
        }

        return [$periodo, $desde, $hasta];
    }

    // Columnas: [título, tipo]. Tipos: texto, dinero, numero, usd
    protected function armar(string $reporte, CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $x = $this->datos($desde, $hasta);
        $d = $desde->toDateString();
        $h = $hasta->toDateString();
        $fecha = fn ($f) => Carbon::parse($f)->format('d/m/Y');
        $total = null;

        switch ($reporte) {
            case 'balance':
                $columnas = [['Concepto', 'texto'], ['Monto', 'dinero']];
                $filas = [
                    ['Ventas cobradas al vender', $x['contado']],
                    ['Abonos de clientes', $x['abonos']],
                    ['Devuelto en efectivo', -$x['devuelto']],
                    ['Compras de contado', -$x['comprasContado']],
                    ['Abonos a proveedores', -$x['abonosCompras']],
                    ['Gastos', -$x['gastado']],
                ];
                $total = ['Balance', $x['entro'] - $x['salio']];
                break;

            case 'ventas':
                $columnas = [['Producto', 'texto'], ['Presentación', 'texto'], ['Cantidad', 'numero'], ['Monto', 'dinero']];
                $filas = $x['productos']->map(fn ($p) => [$p->product_name, $p->variant_name, (float) $p->cantidad, (float) $p->monto])->all();
                $total = ['Total', '', $x['productos']->sum('cantidad'), $x['vendido']];
                break;

            case 'pagos':
                $nombres = ['cash' => 'Efectivo', 'sinpe' => 'SINPE', 'card' => 'Tarjeta'];
                $columnas = [['Forma de pago', 'texto'], ['Dólares', 'usd'], ['Monto', 'dinero']];
                $filas = $x['pagos']->map(fn ($p) => [
                    $p->currency === 'USD' ? 'Dólares' : ($nombres[$p->method] ?? $p->method),
                    $p->currency === 'USD' ? (float) $p->extranjero : null,
                    (float) $p->monto,
                ])->all();
                $filas[] = ['Crédito', null, $x['aCredito']];
                $total = ['Total', null, $x['contado'] + $x['aCredito']];
                break;

            case 'compras':
                $columnas = [['Fecha', 'texto'], ['Proveedor', 'texto'], ['Tipo', 'texto'], ['Total', 'dinero']];
                $filas = DB::table('purchases')->whereNull('voided_at')
                    ->whereDate('purchased_at', '>=', $d)->whereDate('purchased_at', '<=', $h)
                    ->orderBy('purchased_at')->get()
                    ->map(fn ($c) => [$fecha($c->purchased_at), $c->supplier ?: 'Sin proveedor', $c->payment_type === 'credito' ? 'Crédito' : 'Contado', (float) $c->total])->all();
                $total = ['Total', '', '', $x['comprado']];
                break;

            case 'gastos':
                $columnas = [['Fecha', 'texto'], ['Categoría', 'texto'], ['Detalle', 'texto'], ['Pago', 'texto'], ['Monto', 'dinero']];
                $filas = DB::table('expenses as g')
                    ->leftJoin('expense_categories as c', 'c.id', '=', 'g.expense_category_id')
                    ->whereNull('g.voided_at')
                    ->whereDate('g.spent_at', '>=', $d)->whereDate('g.spent_at', '<=', $h)
                    ->orderBy('g.spent_at')
                    ->select('g.spent_at', 'c.name as categoria', 'g.description', 'g.method', 'g.amount')->get()
                    ->map(fn ($g) => [$fecha($g->spent_at), $g->categoria ?? '', $g->description ?? '', ucfirst($g->method), (float) $g->amount])->all();
                $total = ['Total', '', '', '', $x['gastado']];
                break;

            case 'insumos':
                $columnas = [['Insumo', 'texto'], ['Unidad', 'texto'], ['Usado', 'numero'], ['Merma', 'numero'], ['Costo merma', 'dinero']];
                $filas = $x['insumos']->map(fn ($i) => [$i->name, $i->unit, (float) $i->usado, (float) $i->merma, (float) $i->costo_merma])->all();
                $total = ['Total', '', null, null, $x['insumos']->sum('costo_merma')];
                break;

            default:
                $columnas = [['Cierre', 'texto'], ['Cerró', 'texto'], ['Diferencia', 'dinero'], ['Diferencia US$', 'usd']];
                $filas = $x['cajas']->map(fn ($c) => [Carbon::parse($c->closed_at)->format('d/m/Y g:i a'), $c->usuario ?? 'Sin registro', (float) $c->diferencia, (float) $c->diferencia_usd])->all();
                $total = ['Total', '', $x['cajas']->sum('diferencia'), $x['cajas']->sum('diferencia_usd')];
        }

        return ['titulo' => self::REPORTES[$reporte][0], 'columnas' => $columnas, 'filas' => $filas, 'total' => $total];
    }

    public function datos(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $d = $desde->toDateString();
        $h = $hasta->toDateString();
        $entre = fn ($query, string $campo) => $query->whereDate($campo, '>=', $d)->whereDate($campo, '<=', $h);

        $ventas = $entre(DB::table('sales')->where('status', Sale::COMPLETED), 'sold_at');
        $vendido = (float) (clone $ventas)->sum(DB::raw('total - returned'));
        $aCredito = (float) (clone $ventas)->where('is_credit', true)->sum(DB::raw('total - returned'));
        $comprado = (float) $entre(DB::table('purchases')->whereNull('voided_at'), 'purchased_at')->sum('total');
        $gastado = (float) $entre(DB::table('expenses')->whereNull('voided_at'), 'spent_at')->sum('amount');

        $pagos = $entre(DB::table('payments as p')->join('sales as s', 's.id', '=', 'p.sale_id')->where('s.status', Sale::COMPLETED), 's.sold_at')
            ->selectRaw('p.method, p.currency, SUM(p.amount) as monto, SUM(p.amount_foreign) as extranjero')
            ->groupBy('p.method', 'p.currency')->get();

        $contado = (float) $pagos->sum('monto');
        $abonos = (float) $entre(DB::table('credit_payments')->whereNull('voided_at'), 'paid_at')->sum('amount');
        $devuelto = (float) $entre(DB::table('sale_returns'), 'created_at')->sum('cash_refund');
        $comprasContado = (float) $entre(DB::table('purchases')->whereNull('voided_at')->where('payment_type', 'contado'), 'purchased_at')->sum('total');
        $abonosCompras = (float) $entre(
            DB::table('purchase_payments as pp')->join('purchases as c', 'c.id', '=', 'pp.purchase_id')
                ->whereNull('pp.voided_at')->whereNull('c.voided_at')->where('c.payment_type', 'credito'),
            'pp.paid_at'
        )->sum('pp.amount');

        $entro = $contado + $abonos - $devuelto;
        $vales = (float) $entre(DB::table('employee_advances')->whereNull('voided_at'), 'given_at')->sum('amount');
        $planilla = (float) $entre(DB::table('payrolls')->whereNull('voided_at'), 'paid_at')->sum('total');
        $salio = $comprasContado + $abonosCompras + $gastado + $vales + $planilla;

        $devueltos = DB::table('sale_return_items')->selectRaw('sale_item_id, SUM(quantity) as cantidad')->groupBy('sale_item_id');

        $productos = $entre(
            DB::table('sale_items as i')->join('sales as s', 's.id', '=', 'i.sale_id')
                ->leftJoinSub($devueltos, 'r', 'r.sale_item_id', '=', 'i.id')->where('s.status', Sale::COMPLETED),
            's.sold_at'
        )
            ->selectRaw('i.product_name, i.variant_name,
                SUM(i.quantity - COALESCE(r.cantidad, 0)) as cantidad,
                SUM(i.subtotal * (i.quantity - COALESCE(r.cantidad, 0)) / i.quantity * COALESCE(s.total / NULLIF(s.subtotal, 0), 0)) as monto')
            ->groupBy('i.product_name', 'i.variant_name')
            ->havingRaw('SUM(i.quantity - COALESCE(r.cantidad, 0)) > 0')
            ->orderByDesc('cantidad')->get();

        $venta = StockMovement::SALE;
        $anulado = StockMovement::VOID;
        $merma = StockMovement::WASTE;
        $tipoVenta = (new Sale)->getMorphClass();

        $insumos = $entre(DB::table('stock_movements as m')->join('ingredients as g', 'g.id', '=', 'm.ingredient_id'), 'm.created_at')
            ->where(function ($q) use ($venta, $anulado, $merma, $tipoVenta) {
                $q->whereIn('m.type', [$venta, $merma])
                    ->orWhere(fn ($v) => $v->where('m.type', $anulado)->where('m.reference_type', $tipoVenta));
            })
            ->selectRaw('g.name, g.unit,
                -SUM(CASE WHEN m.type <> ? THEN m.quantity ELSE 0 END) as usado,
                SUM(CASE WHEN m.type = ? THEN ABS(m.quantity) ELSE 0 END) as merma,
                SUM(CASE WHEN m.type = ? THEN ABS(m.quantity) * COALESCE(m.unit_cost, 0) ELSE 0 END) as costo_merma',
                [$merma, $merma, $merma])
            ->groupBy('g.id', 'g.name', 'g.unit')->orderBy('g.name')->get();

        $cajas = $entre(DB::table('cash_sessions as c')->leftJoin('users as u', 'u.id', '=', 'c.closed_by')->where('c.status', 'closed'), 'c.closed_at')
            ->selectRaw('c.closed_at, u.name as usuario,
                COALESCE(c.counted_cash, 0) - COALESCE(c.expected_cash, 0) as diferencia,
                COALESCE(c.counted_usd, 0) - COALESCE(c.expected_usd, 0) as diferencia_usd')
            ->orderByDesc('c.closed_at')->get();

        return compact('vendido', 'aCredito', 'comprado', 'gastado', 'contado', 'abonos', 'devuelto',
            'comprasContado', 'abonosCompras', 'vales', 'planilla', 'entro', 'salio', 'pagos', 'productos', 'insumos', 'cajas');
    }
}