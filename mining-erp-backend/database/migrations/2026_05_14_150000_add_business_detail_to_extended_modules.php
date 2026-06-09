<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topography_conciliations', function (Blueprint $table): void {
            $table->string('survey_reference', 120)->nullable()->after('status');
            $table->text('difference_reason')->nullable()->after('survey_reference');
        });

        Schema::table('operational_payments', function (Blueprint $table): void {
            $table->string('front_id', 60)->nullable()->after('shift_id');
            $table->date('calculated_on')->nullable()->after('status');
        });

        Schema::table('equipment_consumptions', function (Blueprint $table): void {
            $table->text('evidence_notes')->nullable()->after('notes');
        });

        Schema::table('warehouse_requisitions', function (Blueprint $table): void {
            $table->text('evidence_notes')->nullable()->after('notes');
            $table->string('responsible_name', 255)->nullable()->after('evidence_notes');
            $table->foreignId('approved_by')->nullable()->after('requested_by')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->timestamp('received_at')->nullable()->after('approved_at');
        });

        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->foreignId('buyer_user_id')->nullable()->after('requested_by')->constrained('users')->nullOnDelete();
            $table->date('ordered_at')->nullable()->after('needed_on');
            $table->date('received_at')->nullable()->after('ordered_at');
        });

        Schema::table('environmental_findings', function (Blueprint $table): void {
            $table->string('permit_reference', 120)->nullable()->after('status');
            $table->text('corrective_action')->nullable()->after('description');
            $table->timestamp('closed_at')->nullable()->after('evidence_notes');
        });
    }

    public function down(): void
    {
        Schema::table('environmental_findings', function (Blueprint $table): void {
            $table->dropColumn(['permit_reference', 'corrective_action', 'closed_at']);
        });

        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('buyer_user_id');
            $table->dropColumn(['ordered_at', 'received_at']);
        });

        Schema::table('warehouse_requisitions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['evidence_notes', 'responsible_name', 'approved_at', 'received_at']);
        });

        Schema::table('equipment_consumptions', function (Blueprint $table): void {
            $table->dropColumn('evidence_notes');
        });

        Schema::table('operational_payments', function (Blueprint $table): void {
            $table->dropColumn(['front_id', 'calculated_on']);
        });

        Schema::table('topography_conciliations', function (Blueprint $table): void {
            $table->dropColumn(['survey_reference', 'difference_reason']);
        });
    }
};
