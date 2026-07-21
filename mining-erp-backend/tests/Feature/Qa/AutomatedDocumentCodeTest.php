<?php

namespace Tests\Feature\Qa;

use App\Modules\Purchasing\Models\PurchaseRequest;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class AutomatedDocumentCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_requisition_and_purchase_codes_are_generated_in_daily_sequence(): void
    {
        Carbon::setTestNow('2026-07-20 08:30:00');

        $firstRequisition = WarehouseRequisition::query()->create([
            'item_name' => 'Explosivo de prueba',
            'quantity' => 10,
            'unit' => 'kg',
        ]);
        $secondRequisition = WarehouseRequisition::query()->create([
            'item_name' => 'Cable',
            'quantity' => 20,
            'unit' => 'm',
        ]);
        $purchase = PurchaseRequest::query()->create([
            'vendor_name' => 'Proveedor de prueba',
            'item_name' => 'Cable',
            'quantity' => 20,
            'unit_price' => 5,
            'unit' => 'm',
        ]);

        $this->assertSame('REQ-20260720-0001', $firstRequisition->request_code);
        $this->assertSame('REQ-20260720-0002', $secondRequisition->request_code);
        $this->assertSame('COMP-20260720-0001', $purchase->request_code);
        $this->assertSame('draft', $firstRequisition->status);
        $this->assertSame('pending', $purchase->status);
    }
}