<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historial y tasa BCV activa
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->string('currency', 10)->default('USD');
            $table->decimal('rate', 14, 4); // Ej: 930.0000
            $table->string('source')->default('BCV'); // BCV o Manual
            $table->boolean('is_active')->default(true);
            $table->timestamp('fetched_at')->useCurrent();
            $table->timestamps();
        });

        // Parámetros administrables del sistema (horarios header, WhatsApp empresa, etc.)
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->default('general'); // general, contact, schedule
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('exchange_rates');
    }
};