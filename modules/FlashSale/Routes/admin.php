<?php

use Illuminate\Support\Facades\Route;
use Modules\FlashSale\Http\Controllers\Admin\FlashSaleAdminController;

Route::prefix('admin/flash-sales')->middleware(['web', 'auth', 'admin'])->group(function () {

    // نصب / حذف نصب
    Route::post('/install',   [FlashSaleAdminController::class, 'install'])->name('admin.flash-sale.install');
    Route::post('/uninstall', [FlashSaleAdminController::class, 'uninstall'])->name('admin.flash-sale.uninstall');

    // CRUD حراج
    Route::get('/',              [FlashSaleAdminController::class, 'index'])->name('admin.flash-sale.index');
    Route::get('/create',        [FlashSaleAdminController::class, 'create'])->name('admin.flash-sale.create');
    Route::post('/',             [FlashSaleAdminController::class, 'store'])->name('admin.flash-sale.store');
    Route::get('/{sale}',        [FlashSaleAdminController::class, 'edit'])->name('admin.flash-sale.edit');
    Route::put('/{sale}',        [FlashSaleAdminController::class, 'update'])->name('admin.flash-sale.update');
    Route::delete('/{sale}',     [FlashSaleAdminController::class, 'destroy'])->name('admin.flash-sale.destroy');

    // مدیریت محصولات یک حراج
    Route::post('/{sale}/products',        [FlashSaleAdminController::class, 'addProduct'])->name('admin.flash-sale.add-product');
    Route::delete('/{sale}/products/{item}', [FlashSaleAdminController::class, 'removeProduct'])->name('admin.flash-sale.remove-product');
});
