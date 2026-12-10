<?php
use App\Shared\Controllers\AuthController;
use App\Shared\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// 🛣️ Shared read-only dashboard and module route registration; web/CSRF middleware applies.
// 🔐 Sign-in is public; everything else (dashboard and all three modules) requires an authenticated user.
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    require __DIR__.'/module1.php';
    require __DIR__.'/module2.php';
    require __DIR__.'/module3.php';
});

// Old bookmarks redirect to named routes; legacy POST dispatch is deliberately not served.
Route::get('/dashboard.php', fn () => to_route('dashboard'));
Route::get('/module1_supplier_order.php', function (Illuminate\Http\Request $request) {
    $route = match ($request->query('tab')) {
        'create-order' => 'module1.purchase-orders.create', 'orders' => 'module1.purchase-orders.index',
        'receive' => 'module1.purchase-orders.receiving', default => 'module1.suppliers.index',
    };
    return to_route($route, $request->except('tab'));
});
Route::get('/module2_inventory_expiry.php', fn (Illuminate\Http\Request $request) => to_route('module2.batches.index', $request->query()));
Route::get('/module3_ingredient_raw.php', function (Illuminate\Http\Request $request) {
    $route = match ($request->query('tab')) {
        'add-material' => 'module3.materials.create', 'adjustments' => 'module3.materials.adjustments', default => 'module3.materials.index',
    };
    return to_route($route, $request->except('tab'));
});
