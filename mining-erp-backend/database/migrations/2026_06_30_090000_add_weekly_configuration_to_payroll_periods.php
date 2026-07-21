<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_periods', function (Blueprint $table): void {
            $table->string('period_type', 20)->default('custom')->after('name');
            $table->unsignedTinyInteger('week_starts_on')->nullable()->after('period_type');
        });

        DB::table('payroll_periods')
            ->update([
                'period_type' => DB::raw("CASE WHEN is_custom_range = 1 THEN 'custom' ELSE 'weekly' END"),
            ]);
    }

    public function down(): void
    {
        Schema::table('payroll_periods', function (Blueprint $table): void {
            $table->dropColumn(['period_type', 'week_starts_on']);
        });
    }
};
