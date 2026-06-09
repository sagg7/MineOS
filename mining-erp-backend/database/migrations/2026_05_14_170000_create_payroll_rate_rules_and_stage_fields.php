<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_rate_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('front_id', 60)->nullable();
            $table->string('crew_code', 60)->nullable();
            $table->string('metric_type', 60);
            $table->string('unit', 20)->nullable();
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('crew_bonus', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->foreignId('approved_by')->nullable()->after('requested_by')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn('approved_at');
        });

        Schema::dropIfExists('payroll_rate_rules');
    }
};
