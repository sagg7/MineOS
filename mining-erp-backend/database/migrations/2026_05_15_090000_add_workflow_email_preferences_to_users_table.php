<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('workflow_email_enabled')
                ->default(true)
                ->after('preferred_theme');
            $table->boolean('workflow_email_critical_only')
                ->default(false)
                ->after('workflow_email_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'workflow_email_enabled',
                'workflow_email_critical_only',
            ]);
        });
    }
};
