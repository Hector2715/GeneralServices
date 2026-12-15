<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diagnostic_requests', function (Blueprint $table) {
            $table->text('technical_report')->nullable()->after('admin_notes');
            $table->decimal('final_amount_usd', 10, 2)->nullable()->after('estimated_max_usd');
        });
    }

    public function down(): void
    {
        Schema::table('diagnostic_requests', function (Blueprint $table) {
            $table->dropColumn(['technical_report', 'final_amount_usd']);
        });
    }
};