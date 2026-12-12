<?php
use App\Modules\Module1SupplierOrders\Controllers\SupplierController;
use App\Modules\Module1SupplierOrders\Controllers\PurchaseOrderController;
use Illuminate\Support\Facades\Route;

// 📦 MODULE 1 | 🛣️ Routes: supplier and purchase-order endpoints.
// 🔐 Every route is inside the shared `auth` group (routes/web.php). Viewing, searching, filtering, sorting and paging are open to
// any signed-in user (Admin and Staff). Every route that creates, changes or deletes Module 1 data, and the Create Purchase Order
// page, also uses the team's `role:admin` middleware (App\Shared\Middleware\EnsureRole): Staff and unknown roles get 403 before the
// Form Request, service, PurchaseOrderStatusPolicy, row lock or transaction runs. Those business safeguards still apply to Admin.
Route::prefix('module1')->name('module1.')->group(function () {
    Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('suppliers', [SupplierController::class, 'store'])->middleware('role:admin')->name('suppliers.store');
    Route::patch('suppliers/{supplier}', [SupplierController::class, 'update'])->where('supplier', '[1-9][0-9]{0,9}')->middleware('role:admin')->name('suppliers.update');
    Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->where('supplier', '[1-9][0-9]{0,9}')->middleware('role:admin')->name('suppliers.destroy');
    Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('purchase-orders/create', [PurchaseOrderController::class, 'create'])->middleware('role:admin')->name('purchase-orders.create');
    Route::get('purchase-orders/receiving', [PurchaseOrderController::class, 'receiving'])->name('purchase-orders.receiving');
    Route::post('purchase-orders', [PurchaseOrderController::class, 'store'])->middleware('role:admin')->name('purchase-orders.store');
    Route::get('purchase-orders/{order}', [PurchaseOrderController::class, 'show'])->where('order', '[1-9][0-9]{0,9}')->name('purchase-orders.show');
    Route::post('purchase-orders/{order}/receive', [PurchaseOrderController::class, 'receive'])->where('order', '[1-9][0-9]{0,9}')->middleware('role:admin')->name('purchase-orders.receive');
    Route::post('purchase-orders/{order}/cancel', [PurchaseOrderController::class, 'cancel'])->where('order', '[1-9][0-9]{0,9}')->middleware('role:admin')->name('purchase-orders.cancel');
    Route::post('purchase-orders/{order}/void', [PurchaseOrderController::class, 'void'])->where('order', '[1-9][0-9]{0,9}')->middleware('role:admin')->name('purchase-orders.void');
});
