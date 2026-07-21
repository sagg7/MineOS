<?php

namespace Tests\Feature\Qa;

use App\Modules\Assets\Models\EquipmentConsumption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * FASE 13 — Consumos de almacén.
 *
 * Invariant: cantidad_retirada = suma_de_distribuciones, with every distribution
 * carrying a positive quantity and a mandatory destination.
 */
final class WarehouseConsumptionAllocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_distributions_must_sum_exactly_to_total(): void
    {
        EquipmentConsumption::assertValidAllocations(100, [
            ['destination_type' => 'front', 'destination_reference' => 'FR-01', 'quantity' => 40],
            ['destination_type' => 'front', 'destination_reference' => 'FR-02', 'quantity' => 60],
        ]);

        $this->addToAssertionCount(1);
    }

    public function test_sum_less_than_total_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        EquipmentConsumption::assertValidAllocations(100, [
            ['destination_type' => 'front', 'destination_reference' => 'FR-01', 'quantity' => 40],
            ['destination_type' => 'front', 'destination_reference' => 'FR-02', 'quantity' => 50],
        ]);
    }

    public function test_sum_greater_than_total_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        EquipmentConsumption::assertValidAllocations(100, [
            ['destination_type' => 'front', 'destination_reference' => 'FR-01', 'quantity' => 70],
            ['destination_type' => 'front', 'destination_reference' => 'FR-02', 'quantity' => 60],
        ]);
    }

    public function test_zero_or_negative_distribution_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        EquipmentConsumption::assertValidAllocations(40, [
            ['destination_type' => 'front', 'destination_reference' => 'FR-01', 'quantity' => 40],
            ['destination_type' => 'front', 'destination_reference' => 'FR-02', 'quantity' => 0],
        ]);
    }

    public function test_missing_destination_reference_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        EquipmentConsumption::assertValidAllocations(40, [
            ['destination_type' => 'front', 'destination_reference' => '', 'quantity' => 40],
        ]);
    }

    public function test_empty_distribution_list_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        EquipmentConsumption::assertValidAllocations(40, []);
    }
}
