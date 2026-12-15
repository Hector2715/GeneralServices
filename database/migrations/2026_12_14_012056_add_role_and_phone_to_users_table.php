<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('customer')->after('email'); // admin, technician, customer
            $table->string('phone')->nullable()->after('role');
            $table->string('specialty')->nullable()->after('phone'); // Ej: Refrigeración, Electricidad (para técnicos)
            $table->boolean('is_active')->default(true)->after('specialty');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'specialty', 'is_active']);
        });
    }
};