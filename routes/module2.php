<?php
use App\Modules\Module2InventoryExpiry\Controllers\BatchController;
use Illuminate\Support\Facades\Route;
// 📅 MODULE 2 | 🛣️ Routes: dessert inventory only.
Route::prefix('module2')->name('module2.')->group(function () {
    Route::get('batches', [BatchController::class, 'index'])->name('batches.index');
    Route::post('batches', [BatchController::class, 'store'])->name('batches.store');
    Route::post('batches/{batch}/adjust', [BatchController::class, 'adjust'])->whereNumber('batch')->name('batches.adjust');
    Route::delete('batches/{batch}', [BatchController::class, 'destroy'])->whereNumber('batch')->middleware('role:admin')->name('batches.destroy');
});
