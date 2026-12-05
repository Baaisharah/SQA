<?php
namespace App\Modules\Module2InventoryExpiry\Services;
use Carbon\CarbonImmutable;
// 📅 MODULE 2 | 🧠 Service: preserve expiry-day and three-day warning thresholds.
class ExpiryService
{
    public function status(string $expiryDate): string
    {
        $today = CarbonImmutable::today(); $expiry = CarbonImmutable::parse($expiryDate);
        if ($expiry->lessThanOrEqualTo($today)) { return 'Expired'; }
        return $expiry->lessThanOrEqualTo($today->addDays(3)) ? 'Expiring Soon' : 'Fresh';
    }
}
