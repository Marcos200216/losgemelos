<?php

return [
    // Día a día
    'sell'        => ['label' => 'Vender',                 'route' => 'sell'],
    'cash'        => ['label' => 'Caja',                   'route' => 'cash.index'],
    'sales'       => ['label' => 'Ventas',                 'route' => 'sales.index'],
    'returns'     => ['label' => 'Devoluciones',           'route' => 'returns.index'],

    // Clientes y dinero
    'clients'     => ['label' => 'Clientes',               'route' => 'clients.index'],
    'receivables' => ['label' => 'Cuentas por cobrar',     'route' => 'receivables.index'],
    'payables'    => ['label' => 'Cuentas por pagar',     'route' => 'payables.index'],
    'expenses'    => ['label' => 'Gastos',                 'route' => 'expenses.index'],

    // Productos e inventario
    'products'    => ['label' => 'Productos',              'route' => 'products.index'],
    'ingredients' => ['label' => 'Ingredientes y recetas', 'route' => 'ingredients.index'],
    'purchases'   => ['label' => 'Compras',                'route' => 'purchases.index'],
    'inventory'   => ['label' => 'Inventario',             'route' => 'inventory.index'],

    // Administración (Usuarios no va aquí: es solo para la administradora)
    'reports'     => ['label' => 'Reportes',               'route' => 'reports.index'],
    'payroll'     => ['label' => 'Planillas',              'route' => 'payroll.index'],
    'settings'    => ['label' => 'Ajustes',                'route' => 'settings.index'],

    // Se mantiene porque ya existe y se usa en las rutas
    'dashboard'   => ['label' => 'Inicio',                 'route' => 'dashboard'],
];