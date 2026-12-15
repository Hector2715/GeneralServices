<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Rubros / Categorías de Servicio (Refrigeración, Climatización, Electricidad, Plomería, etc.)
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('badge_label')->nullable(); // Ej: CLIMATIZACIÓN RESIDENCIAL
            $table->string('icon')->default('wrench');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Equipos o Trabajos específicos dentro de cada categoría
        Schema::create('service_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Ej: Aire Acondicionado Split, Tablero Eléctrico, Bomba de Agua
            $table->string('badge_label')->nullable();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->decimal('base_fee_usd', 10, 2)->default(0); // Tarifa base de diagnóstico/visita
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Fallas o Requerimientos específicos por equipo/trabajo
        Schema::create('service_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_item_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Ej: No enfría, Bota agua, Cortocircuito, Instalación
            $table->text('hint')->nullable(); // Ayuda visual para el cliente
            $table->decimal('estimated_min_usd', 10, 2)->default(0);
            $table->decimal('estimated_max_usd', 10, 2)->default(0);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 4. Ubicaciones / Zonas de cobertura configurables desde Admin
        Schema::create('service_zones', function (Blueprint $table) {
            $table->id();
            $table->string('city')->default('Pariaguán');
            $table->string('zone_name'); // Ej: Casco Central, El Sucre, Zona Industrial
            $table->decimal('surcharge_usd', 10, 2)->default(0); // Recargo traslado si aplica
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 5. Solicitudes de Diagnóstico de Clientes
        Schema::create('diagnostic_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // Ej: GSM-2026-0001
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();

            // Paso 1: Servicio / Equipo (nullable si el cliente especifica uno propio)
            $table->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('custom_service_text')->nullable(); // Si eligió "Especificar otro servicio"

            // Paso 2: Fallas seleccionadas y detalle libre
            $table->json('selected_issue_ids')->nullable();
            $table->text('custom_issue_description')->nullable();

            // Paso 3: Ubicación y contacto del cliente
            $table->foreignId('service_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->text('address_details');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('customer_name');
            $table->string('customer_phone');

            // Paso 4: Presupuesto calculado y tasa BCV congelada del momento
            $table->decimal('estimated_min_usd', 10, 2)->default(0);
            $table->decimal('estimated_max_usd', 10, 2)->default(0);
            $table->decimal('exchange_rate_snapshot', 14, 4)->default(0);

            $table->string('status')->default('pending'); // pending, assigned, in_progress, completed, cancelled
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostic_requests');
        Schema::dropIfExists('service_zones');
        Schema::dropIfExists('service_issues');
        Schema::dropIfExists('service_items');
        Schema::dropIfExists('service_categories');
    }
};