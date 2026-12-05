<?php
use App\Modules\Module3RawMaterials\Controllers\RawMaterialController;
use Illuminate\Support\Facades\Route;
// 🧱 MODULE 3 | 🛣️ Routes: raw materials only.
Route::prefix('module3')->name('module3.')->group(function () {
    Route::get('materials', [RawMaterialController::class, 'index'])->name('materials.index');
    Route::get('materials/create', [RawMaterialController::class, 'create'])->name('materials.create');
    Route::get('materials/adjustments', [RawMaterialController::class, 'adjustments'])->name('materials.adjustments');
    Route::post('materials', [RawMaterialController::class, 'store'])->name('materials.store');
    Route::patch('materials/{material}', [RawMaterialController::class, 'update'])->whereNumber('material')->name('materials.update');
    Route::delete('materials/{material}', [RawMaterialController::class, 'destroy'])->whereNumber('material')->name('materials.destroy');
    Route::post('materials/{material}/adjust', [RawMaterialController::class, 'adjust'])->whereNumber('material')->name('materials.adjust');
});
