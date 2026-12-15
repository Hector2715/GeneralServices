<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ExchangeRate;
use App\Models\ServiceCategory;
use App\Models\ServiceZone;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GeneralServiceSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuario Administrador por defecto
        User::updateOrCreate(
            ['email' => 'admin@generalservicemorales.com'],
            [
                'name' => 'Administrador GSM',
                'password' => Hash::make('Admin1234*'),
                'role' => UserRole::Admin,
                'phone' => '0414-0000000',
            ]
        );

        // 2. Tasa BCV Inicial y Configuración del Header
        ExchangeRate::firstOrCreate(
            ['currency' => 'USD', 'is_active' => true],
            ['rate' => 930.00, 'source' => 'BCV', 'fetched_at' => now()]
        );

        SystemSetting::setValue('business_name', 'General Service Morales', 'general');
        SystemSetting::setValue('business_city', 'Pariaguán', 'general');
        SystemSetting::setValue('business_tagline', 'Refrigeración, Climatización, Electricidad, Plomería y Servicios Generales • Pariaguán', 'general');
        SystemSetting::setValue('business_schedule', 'Lun-Sáb: 8:00 AM - 12:00 PM | 2:00 PM - 5:00 PM', 'schedule');
        SystemSetting::setValue('whatsapp_number', '584140000000', 'contact');

        // 3. Zonas de Cobertura en Pariaguán
        $zones = [
            ['city' => 'Pariaguán', 'zone_name' => 'Casco Central', 'surcharge_usd' => 0],
            ['city' => 'Pariaguán', 'zone_name' => 'Sector El Sucre / Pinto Salinas', 'surcharge_usd' => 0],
            ['city' => 'Pariaguán', 'zone_name' => 'Urbanización La Peña / Las Delicias', 'surcharge_usd' => 2],
            ['city' => 'Pariaguán', 'zone_name' => 'Zona Industrial / Periferia', 'surcharge_usd' => 5],
        ];
        foreach ($zones as $zone) {
            ServiceZone::firstOrCreate(['city' => $zone['city'], 'zone_name' => $zone['zone_name']], $zone);
        }

        // 4. Rubros, Equipos y Fallas Iniciales (Editables 100% desde Admin)
        $climatizacion = ServiceCategory::create([
            'name' => 'Climatización y Refrigeración',
            'badge_label' => 'CLIMATIZACIÓN',
            'icon' => 'snowflake',
            'description' => 'Instalación, mantenimiento y reparación de aires acondicionados y neveras.',
            'sort_order' => 1,
        ]);

        $split = $climatizacion->items()->create([
            'name' => 'Aire Acondicionado Split',
            'badge_label' => 'CLIMATIZACIÓN RESIDENCIAL',
            'icon' => 'wind',
            'description' => 'Equipos de 12.000 a 36.000 BTU',
            'base_fee_usd' => 10,
            'sort_order' => 1,
        ]);

        $split->issues()->createMany([
            ['name' => 'No enfría / Bota aire caliente', 'hint' => 'Posible falta de gas, capacitor o compresor', 'estimated_min_usd' => 25, 'estimated_max_usd' => 65, 'sort_order' => 1],
            ['name' => 'Bota agua hacia adentro', 'hint' => 'Drenaje obstruido o bandeja sucia', 'estimated_min_usd' => 15, 'estimated_max_usd' => 30, 'sort_order' => 2],
            ['name' => 'Mantenimiento Preventivo Completo', 'hint' => 'Lavado con hidrolavadora de evaporador y condensador', 'estimated_min_usd' => 20, 'estimated_max_usd' => 35, 'sort_order' => 3],
            ['name' => 'Instalación de equipo nuevo o usado', 'hint' => 'Incluye vacío y prueba de presión', 'estimated_min_usd' => 45, 'estimated_max_usd' => 80, 'sort_order' => 4],
        ]);

        $ventana = $climatizacion->items()->create([
            'name' => 'Aire Acondicionado de Ventana',
            'badge_label' => 'CLIMATIZACIÓN COMPACTA',
            'icon' => 'grid',
            'description' => 'Equipos compactos residenciales y comerciales',
            'base_fee_usd' => 8,
            'sort_order' => 2,
        ]);

        $ventana->issues()->createMany([
            ['name' => 'No arranca el compresor', 'hint' => 'Revisión eléctrica, capacitor o termostato', 'estimated_min_usd' => 20, 'estimated_max_usd' => 50, 'sort_order' => 1],
            ['name' => 'Mantenimiento general y limpieza', 'hint' => 'Desmontaje y lavado completo', 'estimated_min_usd' => 15, 'estimated_max_usd' => 25, 'sort_order' => 2],
        ]);

        // Rubro Electricidad
        $electricidad = ServiceCategory::create([
            'name' => 'Electricidad Residencial y Comercial',
            'badge_label' => 'ELECTRICIDAD',
            'icon' => 'bolt',
            'description' => 'Reparación de cortocircuitos, tableros, breakers y cableado.',
            'sort_order' => 2,
        ]);

        $tablero = $electricidad->items()->create([
            'name' => 'Tablero Eléctrico / Breakers',
            'badge_label' => 'INSTALACIONES ELÉCTRICAS',
            'icon' => 'zap',
            'description' => 'Diagnóstico de cargas, protectores y brekeras',
            'base_fee_usd' => 10,
            'sort_order' => 1,
        ]);

        $tablero->issues()->createMany([
            ['name' => 'Se dispara el breaker constantemente', 'hint' => 'Sobrecarga o cortocircuito en línea', 'estimated_min_usd' => 20, 'estimated_max_usd' => 55, 'sort_order' => 1],
            ['name' => 'Instalación de protector de voltaje 110V/220V', 'hint' => 'Protección integral para el hogar', 'estimated_min_usd' => 25, 'estimated_max_usd' => 45, 'sort_order' => 2],
        ]);

        // Rubro Plomería / Hidroneumáticos
        $plomeria = ServiceCategory::create([
            'name' => 'Plomería y Sistemas de Agua',
            'badge_label' => 'PLOMERÍA',
            'icon' => 'droplet',
            'description' => 'Bombas de agua, hidroneumáticos, fugas y tuberías.',
            'sort_order' => 3,
        ]);

        $bomba = $plomeria->items()->create([
            'name' => 'Bomba de Agua / Hidroneumático',
            'badge_label' => 'SISTEMAS HIDRÁULICOS',
            'icon' => 'activity',
            'description' => 'Bombas periféricas, centrífugas y tanques',
            'base_fee_usd' => 10,
            'sort_order' => 1,
        ]);

        $bomba->issues()->createMany([
            ['name' => 'La bomba prende pero no sube agua', 'hint' => 'Posible falla de válvula check, sello o cebado', 'estimated_min_usd' => 20, 'estimated_max_usd' => 45, 'sort_order' => 1],
            ['name' => 'Instalación o calibración de presostato', 'hint' => 'Ajuste de presión automática', 'estimated_min_usd' => 15, 'estimated_max_usd' => 35, 'sort_order' => 2],
        ]);
    }
}