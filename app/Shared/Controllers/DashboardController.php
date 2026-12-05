<?php
namespace App\Shared\Controllers;
use App\Shared\Services\DashboardService;
// 🎮 Shared controller: read-only dashboard projection.
class DashboardController
{
    public function __invoke(DashboardService $service) { return view('dashboard', $service->data()); }
}
