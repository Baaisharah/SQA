<?php
namespace Tests\Unit\Module2;
use PHPUnit\Framework\TestCase;
use Carbon\CarbonImmutable;
use App\Modules\Module2InventoryExpiry\Services\ExpiryService;
// 🧪 MODULE 2 — Date boundaries including the existing same-day expiry rule.
class ExpiryServiceTest extends TestCase
{
    public function test_expiry_thresholds(): void
    {
        CarbonImmutable::setTestNow('2026-11-16 12:00:00');
        try {
            $service = new ExpiryService;
            foreach (['2026-11-15' => 'Expired', '2026-11-16' => 'Expired', '2026-11-17' => 'Expiring Soon', '2026-11-19' => 'Expiring Soon', '2026-11-20' => 'Fresh'] as $date => $status) { $this->assertSame($status, $service->status($date)); }
        } finally { CarbonImmutable::setTestNow(); }
    }
}
