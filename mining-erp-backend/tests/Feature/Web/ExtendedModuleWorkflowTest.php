<?php

namespace Tests\Feature\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkflowNotification;
use App\Notifications\WorkflowEmailNotification;
use App\Modules\Environment\Models\EnvironmentalFinding;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftProduction;
use App\Modules\Payments\Models\OperationalPayment;
use App\Modules\Payments\Models\PayrollRateRule;
use App\Modules\Purchasing\Models\PurchaseRequest;
use App\Modules\Topography\Models\TopographyConciliation;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use App\Shared\Application\WorkflowNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ExtendedModuleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_topography_difference_is_calculated_automatically(): void
    {
        $conciliation = TopographyConciliation::query()->create([
            'front_id' => 'FR-01',
            'measured_on' => now()->toDateString(),
            'measured_volume' => 120,
            'reported_volume' => 100,
            'difference_volume' => 0,
            'status' => 'pending',
            'responsible_name' => 'Topo',
        ]);

        $this->assertSame('20.00', $conciliation->fresh()->difference_volume);
    }

    public function test_operational_payment_derives_front_final_amount_and_approval_timestamp(): void
    {
        $shift = Shift::query()->create([
            'shift_code' => 'SH-001',
            'front_id' => 'FR-02',
            'crew_name' => 'Cuadrilla Norte',
            'supervisor_name' => 'Supervisor A',
            'status' => 'closed',
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'loads',
            'quantity' => 2,
            'unit' => 'viajes',
        ]);

        PayrollRateRule::query()->create([
            'front_id' => 'FR-02',
            'crew_code' => null,
            'metric_type' => 'loads',
            'unit' => 'viajes',
            'rate' => 80,
            'crew_bonus' => 40,
            'is_active' => true,
        ]);

        $approver = User::factory()->create();

        $payment = OperationalPayment::query()->create([
            'shift_id' => $shift->id,
            'employee_name' => 'Operador',
            'concept' => '',
            'base_amount' => 0,
            'adjustment_amount' => 25,
            'final_amount' => 0,
            'status' => 'approved',
            'approved_by' => $approver->id,
        ]);

        $payment = $payment->fresh();

        $this->assertSame('FR-02', $payment->front_id);
        $this->assertSame('200.00', $payment->base_amount);
        $this->assertSame('225.00', $payment->final_amount);
        $this->assertNotNull($payment->approved_at);
        $this->assertSame(now()->toDateString(), $payment->calculated_on?->toDateString());
    }

    public function test_purchase_request_derives_requested_data_and_status_dates(): void
    {
        $requisition = WarehouseRequisition::query()->create([
            'request_code' => 'REQ-001',
            'front_id' => 'FR-03',
            'item_name' => 'Diesel',
            'quantity' => 50,
            'unit' => 'L',
            'status' => 'requested',
        ]);

        $request = PurchaseRequest::query()->create([
            'warehouse_requisition_id' => $requisition->id,
            'request_code' => 'COMP-REQ-001',
            'vendor_name' => 'Proveedor Uno',
            'item_name' => '',
            'quantity' => 0,
            'unit' => '',
            'status' => 'ordered',
        ]);

        $request = $request->fresh();

        $this->assertSame('Diesel', $request->item_name);
        $this->assertSame('50.00', $request->quantity);
        $this->assertSame('L', $request->unit);
        $this->assertNotNull($request->ordered_at);
    }

    public function test_environmental_finding_sets_closed_timestamp_from_status(): void
    {
        $finding = EnvironmentalFinding::query()->create([
            'front_id' => 'FR-01',
            'finding_type' => 'Derrame',
            'severity' => 'high',
            'status' => 'closed',
            'observed_on' => now()->toDateString(),
            'description' => 'Incidente controlado',
        ]);

        $this->assertNotNull($finding->fresh()->closed_at);
    }

    public function test_operational_payment_can_be_recalculated_and_approved(): void
    {
        $shift = Shift::query()->create([
            'shift_code' => 'SH-777',
            'front_id' => 'FR-01',
            'crew_name' => 'Cuadrilla Mantenimiento',
            'supervisor_name' => 'Supervisor B',
            'status' => 'closed',
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shift->id,
            'metric_type' => 'hours',
            'quantity' => 3,
            'unit' => 'h',
        ]);

        PayrollRateRule::query()->create([
            'front_id' => 'FR-01',
            'crew_code' => 'CREW-MANTTO',
            'metric_type' => 'hours',
            'unit' => 'h',
            'rate' => 30,
            'crew_bonus' => 30,
            'is_active' => true,
        ]);

        $approver = User::factory()->create();

        $payment = OperationalPayment::query()->create([
            'shift_id' => $shift->id,
            'employee_name' => 'Tecnico',
            'concept' => '',
            'base_amount' => 0,
            'adjustment_amount' => 0,
            'final_amount' => 0,
            'status' => 'draft',
        ]);

        $payment->recalculateFromShift();
        $payment->approve($approver->id);
        $payment = $payment->fresh();

        $this->assertSame('approved', $payment->status);
        $this->assertSame('120.00', $payment->base_amount);
        $this->assertSame($approver->id, $payment->approved_by);
    }

    public function test_warehouse_requisition_can_be_approved_dispatched_and_received(): void
    {
        Notification::fake();

        $approver = User::factory()->create();
        $buyer = $this->activeUserWithPermissions([
            'purchases.requests.view',
            'purchases.requests.update',
        ]);

        $requisition = WarehouseRequisition::query()->create([
            'request_code' => 'REQ-100',
            'front_id' => 'FR-02',
            'item_name' => 'Malla',
            'quantity' => 10,
            'unit' => 'pza',
            'status' => 'draft',
            'evidence_notes' => 'Salida y recepcion documentadas',
        ]);

        $requisition->approve($approver->id);
        $requisition->dispatch();
        $requisition->receive();
        $requisition = $requisition->fresh();

        $this->assertSame('received', $requisition->status);
        $this->assertSame($approver->id, $requisition->approved_by);
        $this->assertNotNull($requisition->approved_at);
        $this->assertNotNull($requisition->received_at);
        $this->assertDatabaseHas('workflow_notifications', [
            'user_id' => $buyer->id,
            'domain' => 'warehouse',
            'title' => 'Requisicion aprobada: REQ-100',
        ]);
        Notification::assertSentTo($buyer, WorkflowEmailNotification::class);
    }

    public function test_purchase_request_can_be_ordered_received_and_cancelled(): void
    {
        Notification::fake();

        $buyer = User::factory()->create();
        $warehouseUser = $this->activeUserWithPermissions([
            'warehouse.requisitions.view',
            'warehouse.requisitions.update',
        ]);

        $request = PurchaseRequest::query()->create([
            'request_code' => 'COMP-1',
            'vendor_name' => 'Proveedor Dos',
            'item_name' => 'Cable',
            'quantity' => 15,
            'unit' => 'm',
            'status' => 'pending',
            'notes' => 'Recepcion registrada',
        ]);

        $request->approve($buyer->id);
        $this->assertSame('approved', $request->fresh()->status);

        $request->order($buyer->id);
        $this->assertSame('ordered', $request->fresh()->status);
        $this->assertDatabaseHas('workflow_notifications', [
            'user_id' => $warehouseUser->id,
            'domain' => 'purchases',
            'title' => 'Compra ordenada: COMP-1',
        ]);
        Notification::assertSentTo($warehouseUser, WorkflowEmailNotification::class);

        $request->receive();
        $this->assertSame('received', $request->fresh()->status);

        $request->cancel();
        $this->assertSame('cancelled', $request->fresh()->status);
    }

    public function test_environmental_finding_can_be_closed_and_reopened(): void
    {
        $finding = EnvironmentalFinding::query()->create([
            'front_id' => 'FR-04',
            'finding_type' => 'Polvo',
            'severity' => 'medium',
            'status' => 'open',
            'observed_on' => now()->toDateString(),
            'description' => 'Seguimiento operativo',
            'corrective_action' => 'Se implementa mitigacion',
            'evidence_notes' => 'Foto de correccion',
        ]);

        $finding->closeFinding();
        $this->assertSame('closed', $finding->fresh()->status);

        $finding->reopen();
        $finding = $finding->fresh();

        $this->assertSame('in_progress', $finding->status);
        $this->assertNull($finding->closed_at);
    }

    public function test_critical_environmental_finding_creates_notifications_for_compliance_users(): void
    {
        Notification::fake();

        $complianceUser = $this->activeUserWithPermissions([
            'environment.findings.view',
            'reporting.compliance.view',
        ]);

        EnvironmentalFinding::query()->create([
            'front_id' => 'FR-09',
            'finding_type' => 'Derrame mayor',
            'severity' => 'critical',
            'status' => 'open',
            'observed_on' => now()->toDateString(),
            'description' => 'Escalamiento inmediato',
        ]);

        $this->assertDatabaseHas('workflow_notifications', [
            'user_id' => $complianceUser->id,
            'domain' => 'compliance',
            'severity' => 'danger',
            'title' => 'Hallazgo critico: Derrame mayor',
        ]);
        Notification::assertSentTo($complianceUser, WorkflowEmailNotification::class);
    }

    public function test_warehouse_dispatch_requires_evidence(): void
    {
        $this->expectException(ValidationException::class);

        $requisition = WarehouseRequisition::query()->create([
            'request_code' => 'REQ-200',
            'front_id' => 'FR-01',
            'item_name' => 'Broca',
            'quantity' => 4,
            'unit' => 'pza',
            'status' => 'approved',
        ]);

        $requisition->dispatch();
    }

    public function test_purchase_order_requires_approval(): void
    {
        $this->expectException(ValidationException::class);

        $request = PurchaseRequest::query()->create([
            'request_code' => 'COMP-200',
            'vendor_name' => 'Proveedor Tres',
            'item_name' => 'Tuberia',
            'quantity' => 7,
            'unit' => 'm',
            'status' => 'pending',
        ]);

        $request->order();
    }

    public function test_closing_environmental_finding_requires_evidence_and_corrective_action(): void
    {
        $this->expectException(ValidationException::class);

        $finding = EnvironmentalFinding::query()->create([
            'front_id' => 'FR-05',
            'finding_type' => 'Ruido',
            'severity' => 'low',
            'status' => 'open',
            'observed_on' => now()->toDateString(),
            'description' => 'Seguimiento',
        ]);

        $finding->closeFinding();
    }

    public function test_workflow_notification_can_be_marked_as_read(): void
    {
        $notification = WorkflowNotification::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Pendiente',
            'body' => 'Revisar flujo',
            'domain' => 'operations',
            'severity' => 'info',
        ]);

        $notification->markAsRead();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_unread_notifications_are_prioritized_by_role_domain_and_severity(): void
    {
        $user = $this->activeUserWithPermissions([
            'warehouse.requisitions.view',
            'warehouse.requisitions.update',
        ]);

        WorkflowNotification::query()->create([
            'user_id' => $user->id,
            'title' => 'Pago',
            'body' => 'Pago pendiente',
            'domain' => 'payments',
            'severity' => 'info',
        ]);

        WorkflowNotification::query()->create([
            'user_id' => $user->id,
            'title' => 'Almacen critico',
            'body' => 'Atender almacen',
            'domain' => 'warehouse',
            'severity' => 'danger',
        ]);

        WorkflowNotification::query()->create([
            'user_id' => $user->id,
            'title' => 'Compras',
            'body' => 'Atender compras',
            'domain' => 'purchases',
            'severity' => 'warning',
        ]);

        $ordered = app(WorkflowNotifier::class)->unreadFor($user);

        $this->assertSame('warehouse', $ordered->first()->domain);
        $this->assertSame('danger', $ordered->first()->severity);
    }

    public function test_workflow_email_can_be_limited_to_critical_alerts(): void
    {
        Notification::fake();

        $user = $this->activeUserWithPermissions(
            ['purchases.requests.view', 'purchases.requests.update'],
            [
                'workflow_email_enabled' => true,
                'workflow_email_critical_only' => true,
            ],
        );

        app(WorkflowNotifier::class)->notifyUsersWithPermissions(
            permissionNames: ['purchases.requests.view'],
            title: 'Operacion normal',
            body: 'Aviso informativo',
            domain: 'purchases',
            severity: 'info',
            actionUrl: 'https://example.test/info',
        );

        app(WorkflowNotifier::class)->notifyUsersWithPermissions(
            permissionNames: ['purchases.requests.view'],
            title: 'Operacion critica',
            body: 'Aviso critico',
            domain: 'purchases',
            severity: 'danger',
            actionUrl: 'https://example.test/danger',
        );

        Notification::assertSentToTimes($user, WorkflowEmailNotification::class, 1);
        Notification::assertSentTo($user, WorkflowEmailNotification::class);
    }

    public function test_workflow_email_can_be_disabled_per_user(): void
    {
        Notification::fake();

        $user = $this->activeUserWithPermissions(
            ['environment.findings.view'],
            [
                'workflow_email_enabled' => false,
                'workflow_email_critical_only' => false,
            ],
        );

        app(WorkflowNotifier::class)->notifyUsersWithPermissions(
            permissionNames: ['environment.findings.view'],
            title: 'Hallazgo critico',
            body: 'Atencion requerida',
            domain: 'compliance',
            severity: 'danger',
            actionUrl: 'https://example.test/critical',
        );

        Notification::assertNothingSent();
        $this->assertDatabaseHas('workflow_notifications', [
            'user_id' => $user->id,
            'domain' => 'compliance',
            'severity' => 'danger',
        ]);
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function activeUserWithPermissions(array $permissionNames, array $attributes = []): User
    {
        $role = Role::query()->create([
            'name' => 'role-'.str()->random(8),
            'label' => 'Workflow role',
        ]);

        $permissions = collect($permissionNames)->map(
            fn (string $permissionName) => Permission::query()->firstOrCreate(
                ['name' => $permissionName],
                [
                    'label' => $permissionName,
                    'module' => 'system',
                ],
            ),
        );

        $role->permissions()->sync($permissions->pluck('id')->all());

        $user = User::factory()->create([
            'is_active' => true,
            ...$attributes,
        ]);

        $user->roles()->sync([$role->id]);

        return $user;
    }
}
