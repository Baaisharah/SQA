<?php
namespace Tests\Unit\Module1;
use PHPUnit\Framework\TestCase;
use App\Modules\Module1SupplierOrders\Policies\PurchaseOrderStatusPolicy;
// 🧪 MODULE 1 — Complete transition matrix for the service's domain policy.
class PurchaseOrderServiceTest extends TestCase
{
    public function test_only_pending_to_a_final_state_is_allowed(): void
    {
        $policy = new PurchaseOrderStatusPolicy;
        foreach (['Pending', 'Received', 'Cancelled', 'Voided'] as $from) {
            foreach (['Pending', 'Received', 'Cancelled', 'Voided', 'Invalid'] as $to) {
                $this->assertSame($from === 'Pending' && in_array($to, ['Received', 'Cancelled', 'Voided']), $policy->allows($from, $to), "$from -> $to");
            }
        }
    }
}
