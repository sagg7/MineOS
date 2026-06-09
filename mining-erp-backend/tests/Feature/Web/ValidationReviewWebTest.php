<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftProduction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ValidationReviewWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_web_user_can_review_from_validation_board(): void
    {
        $user = $this->userWithPermission('shift.validation.review');
        $shift = Shift::query()->create([
            'shift_code' => 'WEB-VAL-01',
            'front_id' => 'FR-10',
            'crew_name' => 'CREW-WEB',
            'supervisor_name' => 'Laura Ibarra',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'volume',
            'quantity' => 80,
            'unit' => 'm3',
        ]);

        $response = $this->actingAs($user)->post(route('operations.validation.review', $shift), [
            'decision' => 'approved',
            'notes' => 'Revision completada desde consola web.',
        ]);

        $response
            ->assertRedirect()
            ->assertSessionHas('status');

        self::assertDatabaseHas('shift_validations', [
            'shift_id' => $shift->id,
            'decision' => 'approved',
            'reviewed_by' => $user->id,
        ]);
    }

    public function test_web_review_requires_permission(): void
    {
        $shift = Shift::query()->create([
            'shift_code' => 'WEB-VAL-02',
            'front_id' => 'FR-11',
            'crew_name' => 'CREW-WEB-2',
            'supervisor_name' => 'Nora Mejia',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())->post(route('operations.validation.review', $shift), [
            'decision' => 'rework',
        ])->assertForbidden();
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->create([
            'name' => $permissionName,
            'label' => $permissionName,
            'module' => 'operations',
        ]);
        $role = Role::query()->create([
            'name' => 'web-validation-reviewer',
            'label' => 'Web Validation Reviewer',
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
