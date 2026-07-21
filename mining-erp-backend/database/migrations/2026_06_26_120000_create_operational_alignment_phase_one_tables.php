<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_segments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->unsignedInteger('sequence')->default(1);
            $table->string('front_id', 60);
            $table->string('crew_code', 120);
            $table->text('notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shift_id', 'sequence']);
        });

        Schema::create('advance_measurements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->foreignId('captured_for_shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->string('front_id', 60);
            $table->string('crew_code', 120)->nullable();
            $table->timestamp('measured_at');
            $table->decimal('advance_meters', 12, 2)->default(0);
            $table->decimal('measured_volume', 12, 2)->default(0);
            $table->text('comments')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->string('photo_name', 255)->nullable();
            $table->string('photo_mime_type', 120)->nullable();
            $table->unsignedBigInteger('photo_size_bytes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['front_id', 'measured_at']);
        });

        Schema::create('shift_blasting_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->unsignedInteger('blast_hole_count')->default(0);
            $table->string('blast_hole_type', 40);
            $table->unsignedInteger('loaded_hole_count')->default(0);
            $table->boolean('fired')->default(false);
            $table->text('notes')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->string('photo_name', 255)->nullable();
            $table->string('photo_mime_type', 120)->nullable();
            $table->unsignedBigInteger('photo_size_bytes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('haulage_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->string('equipment_type', 40);
            $table->string('operator_name', 255);
            $table->string('front_id', 60)->nullable();
            $table->unsignedInteger('bucket_count')->nullable();
            $table->unsignedInteger('trip_count')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shift_id', 'equipment_type']);
        });

        Schema::create('haulage_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('haulage_record_id')->constrained('haulage_records')->cascadeOnDelete();
            $table->string('origin_type', 40);
            $table->string('origin_reference', 120)->nullable();
            $table->string('destination_type', 40);
            $table->string('destination_reference', 120)->nullable();
            $table->unsignedInteger('trip_count')->nullable();
            $table->unsignedInteger('bucket_count')->nullable();
            $table->timestamps();
        });

        Schema::create('topography_conciliation_shift', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('topography_conciliation_id')->constrained('topography_conciliations')->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['topography_conciliation_id', 'shift_id'], 'topography_shift_unique');
        });

        Schema::create('payroll_periods', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_custom_range')->default(false);
            $table->string('project_code', 80)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_period_id')->nullable()->constrained('payroll_periods')->nullOnDelete();
            $table->string('status', 40)->default('draft');
            $table->string('project_code', 80)->nullable();
            $table->string('filters_hash', 120)->nullable();
            $table->timestamp('approved_for_direction_at')->nullable();
            $table->foreignId('approved_for_direction_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('authorized_at')->nullable();
            $table->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payroll_run_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('operational_payment_id')->nullable()->constrained('operational_payments')->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('employee_name', 255);
            $table->decimal('base_amount', 12, 2)->default(0);
            $table->decimal('bonus_amount', 12, 2)->default(0);
            $table->decimal('adjustment_amount', 12, 2)->default(0);
            $table->decimal('final_amount', 12, 2)->default(0);
            $table->text('calculation_context')->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_bonuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_line_id')->constrained('payroll_run_lines')->cascadeOnDelete();
            $table->string('title', 120)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('justification');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payroll_acknowledgements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_line_id')->constrained('payroll_run_lines')->cascadeOnDelete();
            $table->string('status', 40)->default('pending');
            $table->string('delivery_channel', 40)->default('internal_link');
            $table->string('delivery_target', 255)->nullable();
            $table->string('signature_token', 120)->unique();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamp('last_reminded_at')->nullable();
            $table->unsignedInteger('reminder_count')->default(0);
            $table->string('signed_ip', 64)->nullable();
            $table->text('signed_user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('supply_items', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 255);
            $table->string('unit', 20);
            $table->string('category', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('employee_code', 60)->unique();
            $table->string('full_name', 255);
            $table->string('phone', 40)->nullable();
            $table->string('project_code', 80)->nullable();
            $table->string('status', 40)->default('active');
            $table->timestamp('hired_at')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('document_type', 80);
            $table->string('title', 255);
            $table->string('stored_path', 255)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamp('documented_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('safety_talks', function (Blueprint $table): void {
            $table->id();
            $table->date('talk_date');
            $table->string('topic', 255);
            $table->text('summary')->nullable();
            $table->string('evidence_path', 255)->nullable();
            $table->string('evidence_mime_type', 120)->nullable();
            $table->unsignedBigInteger('evidence_size_bytes')->nullable();
            $table->foreignId('front_responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('training_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('training_type', 80);
            $table->string('title', 255);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->boolean('is_onboarding')->default(false);
            $table->text('notes')->nullable();
            $table->string('evidence_path', 255)->nullable();
            $table->string('evidence_mime_type', 120)->nullable();
            $table->unsignedBigInteger('evidence_size_bytes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('training_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_session_id')->constrained('training_sessions')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('status', 40)->default('attended');
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->unique(['training_session_id', 'employee_id'], 'training_employee_unique');
        });

        Schema::create('warehouse_consumption_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_consumption_id')
                ->constrained(table: 'equipment_consumptions', indexName: 'wh_alloc_eq_cons_fk')
                ->cascadeOnDelete();
            $table->string('destination_type', 40);
            $table->string('destination_reference', 120)->nullable();
            $table->decimal('quantity', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_deadline_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('policy_key', 80)->unique();
            $table->string('label', 255);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hour_threshold')->nullable();
            $table->unsignedInteger('reminder_after_hours')->nullable();
            $table->string('channel', 40)->default('internal');
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        $shifts = DB::table('shifts')->select(['id', 'front_id', 'crew_name', 'created_by', 'created_at', 'updated_at'])->get();
        foreach ($shifts as $shift) {
            DB::table('shift_segments')->insert([
                'shift_id' => $shift->id,
                'sequence' => 1,
                'front_id' => $shift->front_id,
                'crew_code' => $shift->crew_name,
                'created_by' => $shift->created_by,
                'created_at' => $shift->created_at,
                'updated_at' => $shift->updated_at,
            ]);
        }

        $conciliations = DB::table('topography_conciliations')
            ->select(['id', 'shift_id', 'created_at', 'updated_at'])
            ->whereNotNull('shift_id')
            ->get();

        foreach ($conciliations as $conciliation) {
            DB::table('topography_conciliation_shift')->insert([
                'topography_conciliation_id' => $conciliation->id,
                'shift_id' => $conciliation->shift_id,
                'created_at' => $conciliation->created_at,
                'updated_at' => $conciliation->updated_at,
            ]);
        }

        DB::table('workflow_deadline_policies')->insert([
            [
                'policy_key' => 'missing_shift_report',
                'label' => 'Aviso por reporte de turno faltante',
                'is_active' => true,
                'hour_threshold' => 20,
                'reminder_after_hours' => null,
                'channel' => 'internal',
                'settings' => json_encode(['target_permission' => 'shift.capture.create']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'policy_key' => 'unsigned_payroll_acknowledgement',
                'label' => 'Recordatorio de firma de pre-nomina',
                'is_active' => true,
                'hour_threshold' => null,
                'reminder_after_hours' => 12,
                'channel' => 'email',
                'settings' => json_encode(['target_status' => 'pending']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_deadline_policies');
        Schema::dropIfExists('warehouse_consumption_allocations');
        Schema::dropIfExists('training_attendance');
        Schema::dropIfExists('training_sessions');
        Schema::dropIfExists('safety_talks');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('supply_items');
        Schema::dropIfExists('payroll_acknowledgements');
        Schema::dropIfExists('payroll_bonuses');
        Schema::dropIfExists('payroll_run_lines');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('topography_conciliation_shift');
        Schema::dropIfExists('haulage_lines');
        Schema::dropIfExists('haulage_records');
        Schema::dropIfExists('shift_blasting_reports');
        Schema::dropIfExists('advance_measurements');
        Schema::dropIfExists('shift_segments');
    }
};
