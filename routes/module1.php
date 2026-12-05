<?php
use App\Modules\Module1SupplierOrders\Controllers\SupplierController;
use App\Modules\Module1SupplierOrders\Controllers\PurchaseOrderController;
use Illuminate\Support\Facades\Route;

// 📦 MODULE 1 | 🛣️ Routes: supplier and purchase-order endpoints.
Route::prefix('module1')->name('module1.')->group(function () {
    Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::patch('suppliers/{supplier}', [SupplierController::class, 'update'])->whereNumber('supplier')->name('suppliers.update');
    Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->whereNumber('supplier')->name('suppliers.destroy');
    Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
    Route::get('purchase-orders/receiving', [PurchaseOrderController::class, 'receiving'])->name('purchase-orders.receiving');
    Route::post('purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
    Route::get('purchase-orders/{order}', [PurchaseOrderController::class, 'show'])->whereNumber('order')->name('purchase-orders.show');
    Route::post('purchase-orders/{order}/receive', [PurchaseOrderController::class, 'receive'])->whereNumber('order')->name('purchase-orders.receive');
    Route::post('purchase-orders/{order}/cancel', [PurchaseOrderController::class, 'cancel'])->whereNumber('order')->name('purchase-orders.cancel');
    Route::post('purchase-orders/{order}/void', [PurchaseOrderController::class, 'void'])->whereNumber('order')->name('purchase-orders.void');
});
