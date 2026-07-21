<?php

namespace Tests\Feature\Qa;

use App\Modules\Purchasing\Models\PurchaseRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * FASE 10 — Requisición, compra y recepción.
 *
 * Exercises the management-approval gate at the $25,000 boundary, the order/
 * receive guards, and the newly configurable threshold. Boundary semantics
 * (before/after IVA, per requisition vs. vendor, split-purchase detection) are
 * pending business decisions and are NOT asserted here.
 */
final class ProcurementGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_gate_boundary_is_inclusive_at_threshold(): void
    {
        $below = $this->purchase(24_999.99);
        $atThreshold = $this->purchase(25_000.00);
        $above = $this->purchase(25_000.01);

        $this->assertFalse($below->requiresManagementApproval());
        $this->assertTrue($atThreshold->requiresManagementApproval());
        $this->assertTrue($above->requiresManagementApproval());
    }

    public function test_order_is_blocked_without_resident_approval(): void
    {
        $request = $this->purchase(5_000);

        $this->expectException(ValidationException::class);
        $request->order();
    }

    public function test_high_value_order_is_blocked_until_management_approves(): void
    {
        $request = $this->purchase(40_000);
        $request->approve();

        try {
            $request->order();
            $this->fail('Expected management approval to be required.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('management_approved_at', $exception->errors());
        }

        $request->approveManagement();
        $request->order();

        $this->assertSame('ordered', $request->fresh()->status);
    }

    public function test_price_change_after_approval_reevaluates_the_gate(): void
    {
        $request = $this->purchase(10_000);
        $request->approve();

        // A post-approval price bump pushes the total over the threshold.
        $request->update(['unit_price' => 30_000, 'quantity' => 1]);

        $this->assertTrue($request->fresh()->requiresManagementApproval());
        $this->expectException(ValidationException::class);
        $request->fresh()->order();
    }

    public function test_threshold_is_configurable(): void
    {
        config(['purchasing.management_approval_threshold' => 10_000]);

        $request = $this->purchase(12_000);

        $this->assertTrue($request->requiresManagementApproval());
    }

    private function purchase(float $total): PurchaseRequest
    {
        return PurchaseRequest::query()->create([
            'request_code' => 'PR-'.str()->random(6),
            'item_name' => 'Explosivo',
            'quantity' => 1,
            'unit_price' => $total,
            'unit' => 'kg',
            'status' => 'pending',
        ]);
    }
}
