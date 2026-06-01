<?php

use Illuminate\Support\Facades\Route;
use Modules\ShopAnalytics\Http\Controllers\Admin\ReportController;

Route::prefix('admin/analytics')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.analytics.')
    ->group(function () {

        // ─── Views ───────────────────────────────────────────────────────────
        Route::get('/',               [ReportController::class, 'dashboard'])->name('dashboard');
        Route::get('/sales',          [ReportController::class, 'sales'])->name('sales');
        Route::get('/products',       [ReportController::class, 'products'])->name('products');
        Route::get('/inventory',      [ReportController::class, 'inventory'])->name('inventory');
        Route::get('/customers',      [ReportController::class, 'customers'])->name('customers');
        Route::get('/abandoned-carts',[ReportController::class, 'abandonedCarts'])->name('abandoned-carts');
        Route::get('/roi',            [ReportController::class, 'roi'])->name('roi');

        // ─── API (ApexCharts) ────────────────────────────────────────────────
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/kpis',            [ReportController::class, 'apiKpis'])->name('kpis');
            Route::get('/sales-chart',     [ReportController::class, 'apiSalesChart'])->name('sales-chart');
            Route::get('/orders-by-status',[ReportController::class, 'apiOrdersByStatus'])->name('orders-by-status');
            Route::get('/sales-report',    [ReportController::class, 'apiSalesReport'])->name('sales-report');
        });

        // ─── Exports ─────────────────────────────────────────────────────────
        Route::get('/export/sales/csv', [ReportController::class, 'exportSalesCsv'])->name('export.sales.csv');
        Route::get('/export/sales/pdf', [ReportController::class, 'exportSalesPdf'])->name('export.sales.pdf');

        // ─── Actions ─────────────────────────────────────────────────────────
        Route::post('/abandoned-carts/{cart}/remind', [ReportController::class, 'sendCartReminder'])
            ->name('abandoned-carts.remind');
    });
