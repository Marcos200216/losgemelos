<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\PurchaseController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureModule;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    // Entrada según los módulos permitidos
    Route::get('/', function () {
        $route = request()->user()->homeRoute();

        abort_if(
            $route === null,
            403,
            'Tu usuario no tiene módulos asignados. Habla con la administradora.'
        );

        return redirect()->route($route);
    })->name('home');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Módulos con permiso por usuario
    Route::middleware(EnsureModule::class . ':sell')->group(function () {
        Route::get('/vender', [\App\Http\Controllers\SellController::class, 'index'])->name('sell');
        Route::post('/vender', [\App\Http\Controllers\SellController::class, 'store'])->name('sell.store');
        Route::post('/vender/{sale}/anular', [\App\Http\Controllers\SellController::class, 'void'])->name('sell.void');
    });

    Route::view('/inicio', 'inicio.index')
        ->middleware(EnsureModule::class . ':dashboard')
        ->name('dashboard');

    // Productos (incluye categorías y variantes)
    Route::middleware(EnsureModule::class . ':products')->group(function () {
        Route::get('/productos', [ProductController::class, 'index'])->name('products.index');
        Route::post('/productos', [ProductController::class, 'store'])->name('products.store');
        Route::put('/productos/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/productos/{product}/activo', [ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('/productos/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::post('/categorias', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categorias/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categorias/{category}/activo', [CategoryController::class, 'toggle'])->name('categories.toggle');
        Route::patch('/categorias/{category}/mover', [CategoryController::class, 'move'])->name('categories.move');
        Route::delete('/categorias/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    // Inventario
    Route::middleware(EnsureModule::class . ':inventory')->group(function () {
        Route::get('/inventario', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventario/{ingredient}/conteo', [InventoryController::class, 'count'])->name('inventory.count');
        Route::post('/inventario/{ingredient}/merma', [InventoryController::class, 'waste'])->name('inventory.waste');
        Route::post('/inventario/ingreso', [InventoryController::class, 'entry'])->name('inventory.entry');
        Route::post('/inventario/cierre', [InventoryController::class, 'close'])->name('inventory.close');
    });

    // Ingredientes y recetas
    Route::middleware(EnsureModule::class . ':ingredients')->group(function () {
        Route::get('/ingredientes', [IngredientController::class, 'index'])->name('ingredients.index');
        Route::post('/ingredientes', [IngredientController::class, 'store'])->name('ingredients.store');
        Route::put('/ingredientes/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
        Route::patch('/ingredientes/{ingredient}/activo', [IngredientController::class, 'toggle'])->name('ingredients.toggle');
        Route::delete('/ingredientes/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');

        Route::put('/recetas/{variant}', [RecipeController::class, 'update'])->name('recipes.update');
    });

    // Ventas
    Route::middleware(EnsureModule::class . ':sales')->group(function () {
        Route::post('/ventas/{sale}/devolver', [\App\Http\Controllers\SaleReturnController::class, 'store'])->name('sales.return');
        Route::get('/ventas', [\App\Http\Controllers\SaleController::class, 'index'])->name('sales.index');
        Route::get('ventas/{sale}/ticket', [\App\Http\Controllers\SaleController::class, 'ticket'])->name('sales.ticket');
        Route::post('/ventas/{sale}/anular', [\App\Http\Controllers\SellController::class, 'void'])->name('sales.void');
    });

    // Clientes
    Route::middleware(EnsureModule::class . ':clients')->group(function () {
        Route::get('/clientes', [\App\Http\Controllers\ClientController::class, 'index'])->name('clients.index');
        Route::post('/clientes', [\App\Http\Controllers\ClientController::class, 'store'])->name('clients.store');
        Route::put('/clientes/{client}', [\App\Http\Controllers\ClientController::class, 'update'])->name('clients.update');
        Route::patch('/clientes/{client}/activo', [\App\Http\Controllers\ClientController::class, 'toggle'])->name('clients.toggle');
    });


    Route::middleware(EnsureModule::class . ':returns')->group(function () {
        Route::get('/devoluciones', [\App\Http\Controllers\ReturnController::class, 'index'])->name('returns.index');
        Route::post('/devoluciones/{sale}', [\App\Http\Controllers\SaleReturnController::class, 'store'])->name('returns.store');
    });

    Route::middleware(EnsureModule::class . ':receivables')->group(function () {
        Route::get('/cuentas-por-cobrar', [\App\Http\Controllers\ReceivableController::class, 'index'])->name('receivables.index');
        Route::post('/cuentas-por-cobrar/abonos', [\App\Http\Controllers\ReceivableController::class, 'store'])->name('receivables.store');
        Route::patch('/cuentas-por-cobrar/abonos/{batch}/anular', [\App\Http\Controllers\ReceivableController::class, 'void'])->name('receivables.void');
    });

    // Cuentas por pagar
    Route::middleware(EnsureModule::class . ':payables')->group(function () {
        Route::get('/cuentas-por-pagar', [\App\Http\Controllers\PayableController::class, 'index'])->name('payables.index');
        Route::post('/cuentas-por-pagar/{purchase}/abonos', [PurchaseController::class, 'pay'])->name('payables.pay');
    });

    // Compras
    Route::middleware(EnsureModule::class . ':purchases')->group(function () {
        Route::get('/compras', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::post('/compras', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::patch('/compras/{purchase}/anular', [PurchaseController::class, 'void'])->name('purchases.void');
        Route::post('/compras/{purchase}/abonos', [PurchaseController::class, 'pay'])->name('purchases.pay');
        Route::patch('/compras/abonos/{payment}/anular', [PurchaseController::class, 'voidPayment'])->name('purchases.payments.void');
    });

    // Gastos
    Route::middleware(EnsureModule::class . ':expenses')->group(function () {
        Route::get('/gastos', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/gastos', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/gastos/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    });

    // Solo administradora (se usará en Usuarios)
    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::get('/usuarios', [\App\Http\Controllers\UserController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [\App\Http\Controllers\UserController::class, 'store'])->name('users.store');
        Route::put('/usuarios/{user}', [\App\Http\Controllers\UserController::class, 'update'])->name('users.update');
        Route::delete('/usuarios/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/reportes', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reportes/{reporte}', [\App\Http\Controllers\ReportController::class, 'show'])->whereIn('reporte', array_keys(\App\Http\Controllers\ReportController::REPORTES))->name('reports.show');
        Route::get('/reportes/{reporte}/excel', [\App\Http\Controllers\ReportController::class, 'export'])->whereIn('reporte', array_keys(\App\Http\Controllers\ReportController::REPORTES))->name('reports.export');
        // Ajustes
        Route::get('/ajustes', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::put('/ajustes/negocio', [\App\Http\Controllers\SettingController::class, 'business'])->name('settings.business');
        Route::put('/ajustes/tipo-cambio', [\App\Http\Controllers\SettingController::class, 'rate'])->name('settings.rate');
        Route::post('/ajustes/tipo-cambio/hacienda', [\App\Http\Controllers\SettingController::class, 'sync'])->name('settings.sync');
        // Planillas
        Route::get('/planillas', [\App\Http\Controllers\PayrollController::class, 'index'])->name('payroll.index');
        Route::put('/planillas/forma-de-pago', [\App\Http\Controllers\PayrollController::class, 'frequency'])->name('payroll.frequency');
        Route::post('/planillas/empleados', [\App\Http\Controllers\PayrollController::class, 'store'])->name('payroll.employees.store');
        Route::put('/planillas/empleados/{employee}', [\App\Http\Controllers\PayrollController::class, 'update'])->name('payroll.employees.update');
        Route::patch('/planillas/empleados/{employee}/activo', [\App\Http\Controllers\PayrollController::class, 'toggle'])->name('payroll.employees.toggle');
                Route::post('/planillas/vales', [\App\Http\Controllers\PayrollController::class, 'storeAdvance'])->name('payroll.advances.store');
        Route::patch('/planillas/vales/{advance}/anular', [\App\Http\Controllers\PayrollController::class, 'voidAdvance'])->name('payroll.advances.void');
                Route::post('/planillas/pagos', [\App\Http\Controllers\PayrollController::class, 'pay'])->name('payroll.pay');
        Route::patch('/planillas/pagos/{payroll}/anular', [\App\Http\Controllers\PayrollController::class, 'voidPayment'])->name('payroll.void');
        Route::get('/planillas/excel', [\App\Http\Controllers\PayrollController::class, 'export'])->name('payroll.export');
    });

    Route::middleware(['auth', \App\Http\Middleware\EnsureModule::class . ':cash'])->group(function () {
        Route::get('/caja', [\App\Http\Controllers\CashController::class, 'index'])->name('cash.index');
        Route::post('/caja/abrir', [\App\Http\Controllers\CashController::class, 'open'])->name('cash.open');
        Route::post('/caja/movimiento', [\App\Http\Controllers\CashController::class, 'movement'])->name('cash.movement');
        Route::post('/caja/cerrar', [\App\Http\Controllers\CashController::class, 'close'])->name('cash.close');
    });
});
