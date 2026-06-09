<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topography_conciliations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->string('front_id', 60);
            $table->date('measured_on');
            $table->decimal('measured_volume', 12, 2)->default(0);
            $table->decimal('reported_volume', 12, 2)->default(0);
            $table->decimal('difference_volume', 12, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->text('evidence_notes')->nullable();
            $table->string('responsible_name', 255);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('operational_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->string('employee_name', 255);
            $table->string('concept', 120);
            $table->decimal('base_amount', 12, 2)->default(0);
            $table->decimal('adjustment_amount', 12, 2)->default(0);
            $table->decimal('final_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('draft');
            $table->text('source_reference')->nullable();
            $table->text('adjustment_notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_consumptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->string('front_id', 60)->nullable();
            $table->string('equipment_name', 120);
            $table->string('supply_name', 120);
            $table->decimal('quantity', 12, 2)->default(0);
            $table->string('unit', 20);
            $table->string('activity', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warehouse_requisitions', function (Blueprint $table): void {
            $table->id();
            $table->string('request_code', 40)->unique();
            $table->string('front_id', 60)->nullable();
            $table->string('item_name', 120);
            $table->decimal('quantity', 12, 2)->default(0);
            $table->string('unit', 20);
            $table->string('status', 20)->default('requested');
            $table->date('required_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_requisition_id')->nullable()->constrained('warehouse_requisitions')->nullOnDelete();
            $table->string('request_code', 40)->unique();
            $table->string('vendor_name', 120)->nullable();
            $table->string('item_name', 120);
            $table->decimal('quantity', 12, 2)->default(0);
            $table->string('unit', 20);
            $table->string('status', 20)->default('pending');
            $table->date('needed_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('environmental_findings', function (Blueprint $table): void {
            $table->id();
            $table->string('front_id', 60)->nullable();
            $table->string('finding_type', 120);
            $table->string('severity', 20)->default('medium');
            $table->string('status', 20)->default('open');
            $table->date('observed_on');
            $table->text('description');
            $table->text('evidence_notes')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('environmental_findings');
        Schema::dropIfExists('purchase_requests');
        Schema::dropIfExists('warehouse_requisitions');
        Schema::dropIfExists('equipment_consumptions');
        Schema::dropIfExists('operational_payments');
        Schema::dropIfExists('topography_conciliations');
    }
};
