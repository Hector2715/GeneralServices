<?php

namespace Tests\Feature;

use App\Services\Schedule\ScheduleStatusService;
use Carbon\Carbon;
use Tests\TestCase;

class ScheduleStatusServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_returns_laborando_within_working_hours_monday_to_saturday(): void
    {
        // Martes 10:30 AM hora de Caracas
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 30, 0, 'America/Caracas'));

        $status = app(ScheduleStatusService::class)->getStatus('Lun-Sáb: 8:00 AM - 5:00 PM');

        $this->assertTrue($status['is_working']);
        $this->assertSame('Laborando', $status['label']);
    }

    public function test_it_returns_fuera_de_servicio_after_hours_and_sundays(): void
    {
        // Martes 6:15 PM hora de Caracas
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 18, 15, 0, 'America/Caracas'));
        $afterHours = app(ScheduleStatusService::class)->getStatus('Lun-Sáb: 8:00 AM - 5:00 PM');

        $this->assertFalse($afterHours['is_working']);
        $this->assertSame('Fuera de Servicio', $afterHours['label']);

        // Domingo 10:00 AM hora de Caracas
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'America/Caracas'));
        $sunday = app(ScheduleStatusService::class)->getStatus('Lun-Sáb: 8:00 AM - 5:00 PM');

        $this->assertFalse($sunday['is_working']);
        $this->assertSame('Fuera de Servicio', $sunday['label']);
    }
}