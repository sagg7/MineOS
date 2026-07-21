<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topography_conciliations', function (Blueprint $table): void {
            $table->dateTime('measured_at')->nullable()->after('front_id');
            $table->string('evidence_path', 255)->nullable()->after('difference_reason');
        });

        $rows = \Illuminate\Support\Facades\DB::table('topography_conciliations')
            ->select(['id', 'measured_on'])
            ->whereNull('measured_at')
            ->whereNotNull('measured_on')
            ->get();

        foreach ($rows as $row) {
            \Illuminate\Support\Facades\DB::table('topography_conciliations')
                ->where('id', $row->id)
                ->update([
                    'measured_at' => "{$row->measured_on} 00:00:00",
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('topography_conciliations', function (Blueprint $table): void {
            $table->dropColumn(['measured_at', 'evidence_path']);
        });
    }
};
