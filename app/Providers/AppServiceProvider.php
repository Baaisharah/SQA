<?php

namespace App\Providers;

use App\Shared\Contracts\MaterialCatalog;
use App\Shared\Contracts\SupplierCatalog;
use App\Shared\Contracts\PurchaseOrderReferences;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Modules\Module1SupplierOrders\Repositories\SupplierRepository;
use App\Modules\Module3RawMaterials\Repositories\RawMaterialRepository;
use App\Shared\Console\CreateUserCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MaterialCatalog::class, RawMaterialRepository::class);
        $this->app->bind(SupplierCatalog::class, SupplierRepository::class);
        $this->app->bind(PurchaseOrderReferences::class, PurchaseOrderRepository::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) { $this->commands([CreateUserCommand::class]); }
    }
}
