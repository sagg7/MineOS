<?php

namespace Tests\Feature\Web;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SafetyTalk;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkflowDeadlinePolicy;
use App\Models\WorkflowNotification;
use App\Modules\Assets\Models\EquipmentConsumption;
use App\Modules\Compliance\Support\ComplianceReportingAggregator;
use App\Modules\Environment\Models\EnvironmentalFinding;
use App\Modules\Operations\Models\HaulageRecord;
use App\Modules\Operations\Models\Shift;
use App\Modules\Operations\Models\ShiftBlastingReport;
use App\Modules\Operations\Models\ShiftProduction;
use App\Modules\Payments\Models\OperationalPayment;
use App\Modules\Payments\Models\PayrollAcknowledgement;
use App\Modules\Payments\Models\PayrollBonus;
use App\Modules\Payments\Models\PayrollPeriod;
use App\Modules\Payments\Models\PayrollRateRule;
use App\Modules\Payments\Models\PayrollRun;
use App\Modules\Payments\Models\PayrollRunLine;
use App\Modules\Payments\Support\PayrollPeriodWindow;
use App\Modules\Payments\Support\PayrollReportingAggregator;
use App\Modules\Purchasing\Models\PurchaseRequest;
use App\Modules\SupplyChain\Support\SupplyChainReportingAggregator;
use App\Modules\Topography\Models\TopographyConciliation;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use App\Notifications\WorkflowEmailNotification;
use App\Shared\Application\WorkflowNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ExtendedModuleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_topography_difference_is_calculated_automatically(): void
    {
        $conciliation = TopographyConciliation::query()->create([
            'front_id' => 'FR-01',
            'measured_at' => now()->setTime(6, 45),
            'measured_on' => now()->toDateString(),
            'measured_volume' => 120,
            'reported_volume' => 100,
            'difference_volume' => 0,
            'status' => 'pending',
            'responsible_name' => 'Topo',
            'evidence_path' => 'topography-evidence/test.jpg',
        ]);

        $this->assertSame('20.00', $conciliation->fresh()->difference_volume);
        $this->assertNotNull($conciliation->fresh()->measured_at);
        $this->assertSame(
            $conciliation->fresh()->measured_at?->toDateString(),
            $conciliation->fresh()->measured_on?->toDateString(),
        );
    }

    public function test_topography_can_recommend_shift_ids_sum_reported_volume_and_sync_pivot(): void
    {
        $shiftA = Shift::query()->create([
            'shift_code' => 'SH-TOPO-1',
            'front_id' => 'FR-01',
            'crew_name' => 'Cuadrilla Uno',
            'supervisor_name' => 'Supervisor Uno',
            'status' => 'closed',
        ]);
        $shiftB = Shift::query()->create([
            'shift_code' => 'SH-TOPO-2',
            'front_id' => 'FR-01',
            'crew_name' => 'Cuadrilla Dos',
            'supervisor_name' => 'Supervisor Dos',
            'status' => 'closed',
        ]);
        $shiftC = Shift::query()->create([
            'shift_code' => 'SH-TOPO-3',
            'front_id' => 'FR-01',
            'crew_name' => 'Cuadrilla Tres',
            'supervisor_name' => 'Supervisor Tres',
            'status' => 'closed',
        ]);

        ShiftProduction::query()->create([
            'shift_id' => $shiftA->id,
            'metric_type' => 'volume',
            'quantity' => 40,
            'unit' => 'm3',
        ]);
        ShiftProduction::query()->create([
            'shift_id' => $shiftB->id,
            'metric_type' => 'volume',
            'quantity' => 35.5,
            'unit' => 'm3',
        ]);
        ShiftProduction::query()->create([
            'shift_id' => $shiftC->id,
            'metric_type' => 'advance',
            'quantity' => 12,
            'unit' => 'm',
        ]);

        $existing = TopographyConciliation::query()->create([
            'shift_id' => $shiftA->id,
            'front_id' => 'FR-01',
            'measured_on' => now()->toDateString(),
            'measured_volume' => 40,
            'reported_volume' => 40,
            'difference_volume' => 0,
            'status' => 'conciliated',
            'responsible_name' => 'Topo Base',
        ]);
        $existing->syncRelatedShifts([$shiftA->id]);

        $recommended = TopographyConciliation::recommendedShiftIdsForFront('FR-01');

        $this->assertSame([$shiftB->id, $shiftC->id], $recommended);
        $this->assertSame(35.5, TopographyConciliation::calculateReportedVolumeForShifts($recommended));

        $conciliation = TopographyConciliation::query()->create([
            'front_id' => 'FR-01',
            'measured_on' => now()->toDateString(),
            'measured_volume' => 90,
            'reported_volume' => TopographyConciliation::calculateReportedVolumeForShifts($recommended),
            'difference_volume' => 0,
            'status' => 'pending',
            'responsible_name' => 'Topo Nuevo',
        ]);
        $conciliation->syncRelatedShifts($recommended);

        $this->assertSame($shiftB->id, $conciliation->fresh()->shift_id);
        $this->assertSame([$shiftB->id, $shiftC->id], $conciliation->shifts()->pluck('shifts.id')->all());
    }

    public function test_blasting_report_and_haulage_lines_can_be_registered(): void
    {
        $shift = Shift::query()->create([
            'shift_code' => 'SH-OPS-9',
            'front_id' => 'FR-02',
            'crew_name' => 'Cuadrilla Produccion',
            'supervisor_name' => 'Supervisor Produccion',
            'status' => 'open',
        ]);

        $blasting = ShiftBlastingReport::query()->create([
            'shift_id' => $shift->id,
            'blast_hole_count' => 18,
            'blast_hole_type' => 'avance',
            'loaded_hole_count' => 16,
            'fired' => true,
            'notes' => 'Cierre operativo registrado',
        ]);

        $haulage = HaulageRecord::query()->create([
            'shift_id' => $shift->id,
            'equipment_type' => 'scooptram',
            'operator_name' => 'Operador Uno',
            'front_id' => 'FR-02',
            'bucket_count' => 14,
            'trip_count' => 7,
            'notes' => 'Acarreo hacia patio',
        ]);
        $haulage->lines()->createMany([
            [
                'origin_type' => 'front',
                'origin_reference' => 'FR-02',
                'destination_type' => 'yard',
                'destination_reference' => 'Patio Norte',
                'trip_count' => 4,
                'bucket_count' => 8,
            ],
            [
                'origin_type' => 'front',
                'origin_reference' => 'FR-02',
                'destination_type' => 'truck',
                'destination_reference' => 'Camion 7',
                'trip_count' => 3,
                'bucket_count' => 6,
            ],
        ]);

        $this->assertTrue($blasting->fresh()->fired);
        $this->assertCount(2, $haulage->fresh()->lines);
        $this->assertSame('truck', $haulage->fresh()->lines[1]->destination_type);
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
        $this->assertSame('resident_approval', PurchaseRequest::query()->create([
            'request_code' => 'COMP-BLOCK-1',
            'vendor_name' => 'Proveedor Base',
            'item_name' => 'Cable',
            'quantity' => 10,
            'unit_price' => 3000,
            'unit' => 'pza',
            'status' => 'pending',
        ])->currentBlockerStage());
    }

    public function test_purchase_request_exposes_workflow_blocker_stage(): void
    {
        $request = PurchaseRequest::query()->create([
            'request_code' => 'COMP-HV-1',
            'vendor_name' => 'Proveedor Critico',
            'item_name' => 'Refacciones',
            'quantity' => 2,
            'unit_price' => 15000,
            'unit' => 'kit',
            'status' => 'pending',
        ]);

        $this->assertSame('resident_approval', $request->currentBlockerStage());

        $request->approve();
        $this->assertSame('management_approval', $request->fresh()->currentBlockerStage());

        $request->approveManagement();
        $this->assertSame('buyer_ordering', $request->fresh()->currentBlockerStage());

        $request->order();
        $this->assertSame('warehouse_reception', $request->fresh()->currentBlockerStage());

        $request->notes = 'Recepcion validada';
        $request->save();
        $request->receive();
        $this->assertSame('completed', $request->fresh()->currentBlockerStage());
    }

    public function test_equipment_consumption_allocations_must_match_total_quantity(): void
    {
        $this->expectException(ValidationException::class);

        EquipmentConsumption::assertValidAllocations(100, [
            [
                'destination_type' => 'front',
                'destination_reference' => 'FR-01',
                'quantity' => 40,
            ],
            [
                'destination_type' => 'front',
                'destination_reference' => 'FR-02',
                'quantity' => 50,
            ],
        ]);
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

    public function test_compliance_and_employee_files_auto_capture_metadata_and_attendance(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('safety-talks/talk-1.jpg', 'talk');
        Storage::disk('public')->put('training-sessions/session-1.jpg', 'session');
        Storage::disk('public')->put('employee-documents/doc-1.pdf', 'document');

        $employee = Employee::query()->create([
            'employee_code' => 'EMP-001',
            'full_name' => 'Operador Mina',
            'status' => 'active',
        ]);

        $talk = SafetyTalk::query()->create([
            'talk_date' => now()->toDateString(),
            'topic' => 'Uso de EPP',
            'summary' => 'Repaso de seguridad diaria.',
            'evidence_path' => 'safety-talks/talk-1.jpg',
        ]);

        $training = TrainingSession::query()->create([
            'training_type' => 'Induccion',
            'title' => 'Nuevo ingreso',
            'is_onboarding' => true,
            'evidence_path' => 'training-sessions/session-1.jpg',
        ]);
        $training->attendees()->attach($employee->id, [
            'status' => 'completed',
            'recorded_at' => now(),
        ]);

        $document = EmployeeDocument::query()->create([
            'employee_id' => $employee->id,
            'document_type' => 'onboarding',
            'title' => 'Constancia de induccion',
            'stored_path' => 'employee-documents/doc-1.pdf',
        ]);

        $this->assertSame(4, $talk->fresh()->evidence_size_bytes);
        $this->assertNotNull($talk->fresh()->evidence_mime_type);
        $this->assertSame(7, $training->fresh()->evidence_size_bytes);
        $this->assertSame(1, $training->fresh()->attendees()->count());
        $this->assertSame('completed', $employee->fresh()->trainingSessions()->first()?->pivot?->status);
        $this->assertSame(8, $document->fresh()->size_bytes);
        $this->assertNotNull($document->fresh()->mime_type);
    }

    public function test_payroll_period_can_normalize_operational_week_from_reference_date(): void
    {
        [$startsOn, $endsOn] = PayrollPeriodWindow::fromReferenceDate('2026-06-26', 4);

        $period = PayrollPeriod::query()->create([
            'name' => 'Semana operativa',
            'period_type' => 'weekly',
            'week_starts_on' => 4,
            'starts_on' => '2026-06-26',
            'ends_on' => '2026-06-30',
        ]);

        $this->assertSame('2026-06-25', $startsOn->toDateString());
        $this->assertSame('2026-07-01', $endsOn->toDateString());
        $this->assertSame('2026-06-25', $period->fresh()->starts_on?->toDateString());
        $this->assertSame('2026-07-01', $period->fresh()->ends_on?->toDateString());
        $this->assertFalse($period->fresh()->is_custom_range);
        $this->assertSame(4, $period->fresh()->week_starts_on);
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
            'title' => 'Hallazgo crítico: Derrame mayor',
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

    public function test_purchase_order_above_threshold_requires_management_approval(): void
    {
        $this->expectException(ValidationException::class);

        $buyer = User::factory()->create();

        $request = PurchaseRequest::query()->create([
            'request_code' => 'COMP-25000',
            'vendor_name' => 'Proveedor Cuatro',
            'item_name' => 'Explosivo',
            'quantity' => 10,
            'unit_price' => 3000,
            'unit' => 'pza',
            'status' => 'pending',
        ]);

        $request->approve($buyer->id);
        $request->order($buyer->id);
    }

    public function test_purchase_order_can_continue_after_management_approval(): void
    {
        $buyer = User::factory()->create();

        $request = PurchaseRequest::query()->create([
            'request_code' => 'COMP-25001',
            'vendor_name' => 'Proveedor Cinco',
            'item_name' => 'Refaccion mayor',
            'quantity' => 5,
            'unit_price' => 6000,
            'unit' => 'pza',
            'status' => 'pending',
            'notes' => 'Recepcion con soporte',
        ]);

        $request->approve($buyer->id);
        $request->approveManagement($buyer->id);
        $request->order($buyer->id);

        $this->assertSame('30000.00', $request->fresh()->estimated_total);
        $this->assertNotNull($request->fresh()->management_approved_at);
        $this->assertSame('ordered', $request->fresh()->status);
    }

    public function test_supply_chain_reporting_groups_blockers_by_stage(): void
    {
        $requisition = WarehouseRequisition::query()->create([
            'request_code' => 'REQ-BLOCK-1',
            'front_id' => 'FR-09',
            'item_name' => 'Cable',
            'quantity' => 15,
            'unit' => 'm',
            'status' => 'approved',
        ]);

        PurchaseRequest::query()->create([
            'warehouse_requisition_id' => $requisition->id,
            'request_code' => 'COMP-BLOCK-1',
            'vendor_name' => 'Proveedor Stage',
            'item_name' => 'Cable',
            'quantity' => 10,
            'unit_price' => 3000,
            'unit' => 'm',
            'status' => 'approved',
        ]);

        $summary = app(SupplyChainReportingAggregator::class)->build();

        $this->assertSame(1, $summary['metrics']['management_pending']);
        $this->assertSame('management', $summary['blockers']->first()['stage']);
        $this->assertSame('FR-09', $summary['front_totals']->first()['front_id']);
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

    public function test_payroll_run_can_generate_lines_apply_bonus_and_manage_acknowledgements(): void
    {
        Notification::fake();

        $employeeUser = User::factory()->create([
            'workflow_email_enabled' => true,
            'workflow_email_critical_only' => false,
        ]);
        $shift = Shift::query()->create([
            'shift_code' => 'SH-PAY-1',
            'front_id' => 'FR-01',
            'crew_name' => 'CREW-NORTE',
            'supervisor_name' => 'Supervisor Pago',
            'status' => 'closed',
        ]);
        OperationalPayment::query()->create([
            'shift_id' => $shift->id,
            'front_id' => 'FR-01',
            'employee_name' => 'Operador Pago',
            'concept' => 'Corte operativo',
            'base_amount' => 100,
            'adjustment_amount' => 25,
            'final_amount' => 0,
            'status' => 'approved',
            'approved_by' => $employeeUser->id,
            'calculated_on' => now()->toDateString(),
        ]);

        $period = PayrollPeriod::query()->create([
            'name' => 'Semana 26',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addDay(),
            'created_by' => $employeeUser->id,
        ]);
        $run = PayrollRun::query()->create([
            'payroll_period_id' => $period->id,
            'status' => 'draft',
            'created_by' => $employeeUser->id,
        ]);

        $run->generateLinesFromOperationalPayments();
        $line = $run->fresh()->lines()->first();
        $line->employee_id = $employeeUser->id;
        $line->save();

        Employee::query()->create([
            'user_id' => $employeeUser->id,
            'employee_code' => 'EMP-PAY-1',
            'full_name' => 'Operador Pago',
            'phone' => '+5215550001111',
            'status' => 'active',
        ]);

        PayrollBonus::query()->create([
            'payroll_run_line_id' => $line->id,
            'title' => 'Bono puntual',
            'amount' => 15,
            'justification' => 'Ajuste excepcional con texto libre',
            'created_by' => $employeeUser->id,
        ]);

        $this->assertSame('140.00', $line->fresh()->final_amount);

        $run->approveForDirection($employeeUser->id);
        $acknowledgement = $line->fresh()->acknowledgement;

        $this->assertNotNull($acknowledgement);
        $this->assertSame('pending_direction', $run->fresh()->status);
        $this->assertNotNull($acknowledgement->delivered_at);
        $this->assertSame('whatsapp_link', $acknowledgement->delivery_channel);
        $this->assertSame('+5215550001111', $acknowledgement->delivery_target);

        $acknowledgement->remind($employeeUser);
        Notification::assertSentTo($employeeUser, WorkflowEmailNotification::class);

        try {
            $run->authorize($employeeUser->id);
            $this->fail('Authorization should be blocked while signatures are pending.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('firmas pendientes', $exception->errors()['status'][0]);
        }

        $acknowledgement->sign('127.0.0.1', 'PHPUnit');
        $this->assertSame('signed', $acknowledgement->fresh()->status);

        $run->authorize($employeeUser->id);
        $this->assertSame('authorized', $run->fresh()->status);
    }

    public function test_payroll_acknowledgement_public_link_renders_and_signs(): void
    {
        $employeeUser = User::factory()->create();
        $period = PayrollPeriod::query()->create([
            'name' => 'Semana publica',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addDay(),
        ]);
        $run = PayrollRun::query()->create([
            'payroll_period_id' => $period->id,
            'status' => 'pending_direction',
        ]);
        $shift = Shift::query()->create([
            'shift_code' => 'SH-PUBLIC-1',
            'front_id' => 'FR-09',
            'crew_name' => 'Crew Publica',
            'supervisor_name' => 'Supervisor Publico',
            'status' => 'closed',
        ]);
        $line = PayrollRunLine::query()->create([
            'payroll_run_id' => $run->id,
            'shift_id' => $shift->id,
            'employee_id' => $employeeUser->id,
            'employee_name' => 'Empleado Publico',
            'base_amount' => 200,
            'bonus_amount' => 50,
            'adjustment_amount' => 10,
            'final_amount' => 260,
            'calculation_context' => 'Resumen individual compartido por enlace',
        ]);
        $acknowledgement = PayrollAcknowledgement::query()->create([
            'payroll_run_line_id' => $line->id,
            'status' => 'pending',
            'delivery_channel' => 'internal_link',
            'delivery_target' => $employeeUser->email,
            'signature_token' => 'public-payroll-token',
            'delivered_at' => now()->subHour(),
        ]);

        $show = $this->get(route('payroll.acknowledgements.show', ['token' => $acknowledgement->signature_token]));
        $show->assertOk();
        $show->assertSee('Empleado Publico');
        $show->assertSee('Resumen individual compartido por enlace');

        $sign = $this->post(route('payroll.acknowledgements.sign', ['token' => $acknowledgement->signature_token]));
        $sign->assertRedirect(route('payroll.acknowledgements.show', ['token' => $acknowledgement->signature_token]));

        $this->assertSame('signed', $acknowledgement->fresh()->status);

        $run->authorize($employeeUser->id);
        $this->assertSame('authorized', $run->fresh()->status);
    }

    public function test_payroll_reporting_aggregates_signature_queue_and_bonus_totals(): void
    {
        $employeeUser = User::factory()->create();
        $shift = Shift::query()->create([
            'shift_code' => 'SH-RPT-1',
            'front_id' => 'FR-77',
            'crew_name' => 'Crew Reporte',
            'supervisor_name' => 'Supervisor Reporte',
            'status' => 'closed',
        ]);

        $period = PayrollPeriod::query()->create([
            'name' => 'Semana reporte',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addDay(),
        ]);
        $run = PayrollRun::query()->create([
            'payroll_period_id' => $period->id,
            'status' => 'pending_direction',
        ]);
        $line = PayrollRunLine::query()->create([
            'payroll_run_id' => $run->id,
            'shift_id' => $shift->id,
            'employee_id' => $employeeUser->id,
            'employee_name' => 'Empleado Reporte',
            'base_amount' => 100,
            'bonus_amount' => 20,
            'adjustment_amount' => 5,
            'final_amount' => 125,
        ]);
        PayrollAcknowledgement::query()->create([
            'payroll_run_line_id' => $line->id,
            'status' => 'pending',
            'delivery_channel' => 'internal_link',
            'delivery_target' => $employeeUser->email,
            'signature_token' => 'agg-token',
            'delivered_at' => now()->subHour(),
            'reminder_count' => 2,
        ]);

        $summary = app(PayrollReportingAggregator::class)->build();

        $this->assertSame(1, $summary['metrics']['pending_signatures']);
        $this->assertSame(20.0, $summary['metrics']['bonus_total']);
        $this->assertSame('FR-77', $summary['front_totals']->first()['front_id']);
        $this->assertSame('Empleado Reporte', $summary['signature_queue']->first()['employee_name']);
    }

    public function test_deadline_command_reminds_unsigned_payroll_and_missing_shift_reports(): void
    {
        Notification::fake();

        $supervisor = $this->activeUserWithPermissions([
            'shift.capture.create',
        ]);
        $employeeUser = User::factory()->create();

        $lateShift = Shift::query()->create([
            'shift_code' => 'SH-LATE-1',
            'front_id' => 'FR-03',
            'crew_name' => 'Crew Late',
            'supervisor_name' => 'Supervisor Late',
            'status' => 'open',
        ]);
        $lateShift->forceFill([
            'created_at' => now()->subHours(24),
            'updated_at' => now()->subHours(24),
        ])->saveQuietly();

        $period = PayrollPeriod::query()->create([
            'name' => 'Semana recordatorio',
            'starts_on' => now()->subDays(3),
            'ends_on' => now()->subDays(1),
        ]);
        $run = PayrollRun::query()->create([
            'payroll_period_id' => $period->id,
            'status' => 'pending_direction',
        ]);
        $line = PayrollRunLine::query()->create([
            'payroll_run_id' => $run->id,
            'employee_id' => $employeeUser->id,
            'employee_name' => 'Empleado recordatorio',
            'base_amount' => 80,
            'bonus_amount' => 0,
            'adjustment_amount' => 0,
            'final_amount' => 80,
        ]);
        PayrollAcknowledgement::query()->create([
            'payroll_run_line_id' => $line->id,
            'status' => 'pending',
            'delivery_channel' => 'internal_link',
            'delivery_target' => $employeeUser->email,
            'signature_token' => 'token-recordatorio',
            'delivered_at' => now()->subHours(13),
        ]);

        WorkflowDeadlinePolicy::query()->firstOrCreate(
            ['policy_key' => 'missing_shift_report'],
            [
                'label' => 'Aviso por reporte de turno faltante',
                'is_active' => true,
                'hour_threshold' => 20,
                'channel' => 'internal',
                'settings' => ['target_permission' => 'shift.capture.create'],
            ],
        );
        WorkflowDeadlinePolicy::query()->firstOrCreate(
            ['policy_key' => 'unsigned_payroll_acknowledgement'],
            [
                'label' => 'Recordatorio de firma de pre-nomina',
                'is_active' => true,
                'reminder_after_hours' => 12,
                'channel' => 'email',
                'settings' => ['target_status' => 'pending'],
            ],
        );

        Artisan::call('mineos:process-workflow-deadlines');

        $this->assertDatabaseHas('workflow_notifications', [
            'user_id' => $supervisor->id,
            'domain' => 'operations',
            'severity' => 'warning',
        ]);
        $this->assertDatabaseHas('workflow_notifications', [
            'user_id' => $employeeUser->id,
            'domain' => 'payments',
            'severity' => 'warning',
        ]);
    }

    public function test_employee_training_and_documents_are_linked_for_onboarding(): void
    {
        $user = User::factory()->create();
        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-001',
            'full_name' => 'Empleado Uno',
            'status' => 'active',
        ]);

        EmployeeDocument::query()->create([
            'employee_id' => $employee->id,
            'document_type' => 'onboarding',
            'title' => 'Papeleria inicial',
            'documented_at' => now(),
            'uploaded_by' => $user->id,
        ]);

        $session = TrainingSession::query()->create([
            'training_type' => 'induccion',
            'title' => 'Curso de ingreso',
            'is_onboarding' => true,
            'created_by' => $user->id,
        ]);
        $session->attendees()->attach($employee->id, [
            'status' => 'attended',
            'recorded_at' => now(),
        ]);

        $this->assertCount(1, $employee->fresh()->documents);
        $this->assertCount(1, $employee->fresh()->trainingSessions);
        $this->assertTrue($employee->fresh()->trainingSessions->first()->is_onboarding);
    }

    public function test_compliance_reporting_counts_topography_links_and_onboarding_activity(): void
    {
        $user = User::factory()->create();
        $employee = Employee::query()->create([
            'employee_code' => 'EMP-CMP-1',
            'full_name' => 'Empleado Cumplimiento',
            'status' => 'active',
        ]);
        $shift = Shift::query()->create([
            'shift_code' => 'SH-CMP-1',
            'front_id' => 'FR-CMP',
            'crew_name' => 'Crew Compliance',
            'supervisor_name' => 'Supervisor Compliance',
            'status' => 'closed',
        ]);
        $conciliation = TopographyConciliation::query()->create([
            'front_id' => 'FR-CMP',
            'measured_on' => now()->toDateString(),
            'measured_volume' => 10,
            'reported_volume' => 8,
            'difference_volume' => 2,
            'status' => 'pending',
            'responsible_name' => 'Topo Compliance',
        ]);
        $conciliation->syncRelatedShifts([$shift->id]);

        SafetyTalk::query()->create([
            'talk_date' => now()->toDateString(),
            'topic' => 'Charla diaria',
            'summary' => 'Resumen',
            'created_by' => $user->id,
        ]);
        $training = TrainingSession::query()->create([
            'training_type' => 'induccion',
            'title' => 'Onboarding compliance',
            'is_onboarding' => true,
            'created_by' => $user->id,
        ]);
        $training->attendees()->attach($employee->id, [
            'status' => 'attended',
            'recorded_at' => now(),
        ]);

        $summary = app(ComplianceReportingAggregator::class)->build();

        $this->assertSame(1, $summary['metrics']['topography_shift_links']);
        $this->assertSame(1, $summary['metrics']['safety_talks']);
        $this->assertSame(1, $summary['metrics']['onboarding_attendance']);
    }

    public function test_equipment_consumption_can_split_allocations(): void
    {
        $consumption = EquipmentConsumption::query()->create([
            'front_id' => 'FR-01',
            'equipment_name' => 'Jumbo',
            'supply_name' => 'Diesel',
            'quantity' => 100,
            'unit' => 'L',
        ]);

        $consumption->allocations()->createMany([
            [
                'destination_type' => 'front',
                'destination_reference' => 'FR-01',
                'quantity' => 40,
                'notes' => 'Primer frente',
            ],
            [
                'destination_type' => 'front',
                'destination_reference' => 'FR-02',
                'quantity' => 60,
                'notes' => 'Segundo frente',
            ],
        ]);

        $this->assertSame(100.0, (float) $consumption->fresh()->allocations->sum('quantity'));
        $this->assertCount(2, $consumption->fresh()->allocations);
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
