<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->decimal('unit_price', 12, 2)->default(0)->after('quantity');
            $table->decimal('estimated_total', 12, 2)->default(0)->after('unit_price');
            $table->foreignId('management_approved_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
            $table->timestamp('management_approved_at')->nullable()->after('management_approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('management_approved_by');
            $table->dropColumn(['management_approved_at', 'estimated_total', 'unit_price']);
        });
    }
};
